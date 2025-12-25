<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;

class PenerimaController extends Controller
{
    /** @var \Kreait\Firebase\Database */
    protected $db;

    public function __construct()
    {
        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');
        $envJson = env('FIREBASE_CREDENTIALS_JSON');

        $isAbsolute = function (string $p): bool {
            return str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p) === 1;
        };

        if ($envPath) {
            $credPath = $isAbsolute($envPath) ? $envPath : base_path($envPath);
            if (is_dir($credPath)) {
                throw new \RuntimeException("FIREBASE_CREDENTIALS mengarah ke folder: {$credPath}");
            }
            if (!is_file($credPath)) {
                throw new \RuntimeException("File kredensial tidak ditemukan: {$credPath}");
            }
            $factory = $factory->withServiceAccount($credPath);
        } elseif (!empty($envJson)) {
            $decoded = json_decode($envJson, true);
            if (!is_array($decoded)) {
                throw new \RuntimeException('FIREBASE_CREDENTIALS_JSON tidak valid.');
            }
            $factory = $factory->withServiceAccount($decoded);
        } elseif (is_file(storage_path('app/firebase/service-account.json'))) {
            $factory = $factory->withServiceAccount(storage_path('app/firebase/service-account.json'));
        } else {
            throw new \RuntimeException('Firebase credentials tidak ditemukan.');
        }

        if ($url = env('FIREBASE_DATABASE_URL')) {
            $factory = $factory->withDatabaseUri($url);
        }

        $this->db = $factory->createDatabase();
    }

    /* ======================= INDEX ======================= */
    public function index(Request $request)
    {
        $qnik = trim($request->query('nik', $request->query('q', '')));

        $now = Carbon::now();
        $tahunRaw = (string) $request->query('tahun', $now->year);
        $bulanRaw = (string) $request->query('bulan', $now->month);

        $isTahunAll = (strtolower($tahunRaw) === 'semua');
        $isBulanAll = (strtolower($bulanRaw) === 'semua');

        $tahun = $isTahunAll ? null : (int) $tahunRaw;
        $bulan = $isBulanAll ? null : (int) $bulanRaw;

        $jenisParam  = (string) $request->query('jenis', 'Semua');
        $jenisFilter = strtolower(trim($jenisParam));

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage <= 0) {
            $perPage = 10;
        }

        $rows = [];

        $okJenis = function (array $r) use ($jenisFilter): bool {
            if ($jenisFilter === '' || $jenisFilter === 'semua') {
                return true;
            }
            $jb = $r['jenis_bantuan'] ?? [];
            if (!is_array($jb)) {
                $jb = ($jb !== '' ? [$jb] : []);
            }
            foreach ($jb as $j) {
                if (strtolower((string) $j) === $jenisFilter) {
                    return true;
                }
            }
            return false;
        };

        /* ======== SEARCH MODE: jika nik/q diisi → filter tetap dihormati ======== */
        if ($qnik !== '') {
            $root = $this->db->getReference('penerima_periode')->getValue();
            $seen = [];

            if (is_array($root)) {
                foreach ($root as $thKey => $yearNode) {
                    if (!is_array($yearNode)) {
                        continue;
                    }
                    $th = (int) $thKey;

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }

                    foreach ($yearNode as $blKey => $nikMap) {
                        if (!is_array($nikMap)) {
                            continue;
                        }
                        $bl = (int) $blKey;

                        if ($bulan !== null && $bl !== $bulan) {
                            continue;
                        }

                        foreach ($nikMap as $nikKey => $node) {
                            if (stripos((string) $nikKey, $qnik) === false) {
                                continue;
                            }
                            if (!is_array($node)) {
                                continue;
                            }

                            $pick   = null;
                            $pickTs = -1;

                            if ($this->looksLikeRow($node)) {
                                if ($okJenis($node)) {
                                    $pick   = $node;
                                    $pickTs = strtotime((string) ($node['updated_at'] ?? $node['tanggal'] ?? '1970-01-01'));
                                }
                            } else {
                                foreach ($node as $pushId => $r) {
                                    if (!is_array($r) || !$okJenis($r)) {
                                        continue;
                                    }
                                    $ts = strtotime((string) ($r['updated_at'] ?? $r['tanggal'] ?? '1970-01-01'));
                                    if ($ts >= $pickTs) {
                                        $pickTs = $ts;
                                        $pick   = $r + ['_id' => (string) $pushId];
                                    }
                                }
                            }

                            if ($pick) {
                                $jb = $pick['jenis_bantuan'] ?? [];
                                if (!is_array($jb)) {
                                    $jb = ($jb !== '' ? [$jb] : []);
                                }
                                $pick['jenis_bantuan'] = $jb;
                                $pick['nik']           = (string) $nikKey;
                                $pick['tahun']         = $th;
                                $pick['bulan']         = $bl;
                                $rows[]                = $pick;
                                $seen[$nikKey . '#' . $th . '-' . $bl] = true;
                            }
                        }
                    }
                }
            }

            // fallback dari node 'penerima' (tetap hormati tahun/bulan/jenis)
            $all = $this->db->getReference('penerima')->getValue() ?? [];
            if (is_array($all)) {
                foreach ($all as $nik => $r) {
                    if (stripos((string) $nik, $qnik) === false) {
                        continue;
                    }

                    $tgl = $r['tanggal'] ?? null;
                    $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                    $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }
                    if ($bulan !== null && $bl !== $bulan) {
                        continue;
                    }

                    $jb = $r['jenis_bantuan'] ?? [];
                    if (!is_array($jb)) {
                        $jb = ($jb !== '' ? [$jb] : []);
                    }
                    $r['jenis_bantuan'] = $jb;

                    if (!$okJenis($r)) {
                        continue;
                    }

                    $sig = $nik . '#' . $th . '-' . $bl;
                    if ($th && $bl && isset($seen[$sig])) {
                        continue;
                    }

                    $r['nik']   = (string) $nik;
                    $r['tahun'] = $th;
                    $r['bulan'] = $bl;
                    $rows[]     = $r;
                }
            }

            usort($rows, function ($a, $b) {
                $ta = strtotime((string) ($a['updated_at'] ?? $a['tanggal'] ?? '1970-01-01'));
                $tb = strtotime((string) ($b['updated_at'] ?? $b['tanggal'] ?? '1970-01-01'));
                if ($ta === $tb) {
                    return strcmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? ''));
                }
                return $tb <=> $ta;
            });
        }
        /* ======== FILTER MODE (default): pakai tahun+bulan+jenis (support "Semua") ======== */
        else {
            $rootPeriode = $this->db->getReference('penerima_periode')->getValue() ?? [];
            $foundAny    = false;

            if (is_array($rootPeriode) && !empty($rootPeriode)) {
                foreach ($rootPeriode as $thKey => $months) {
                    if (!is_array($months)) {
                        continue;
                    }
                    $th = (int) $thKey;

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }

                    foreach ($months as $blKey => $nikMap) {
                        if (!is_array($nikMap)) {
                            continue;
                        }
                        $bl = (int) $blKey;

                        if ($bulan !== null && $bl !== $bulan) {
                            continue;
                        }

                        $foundAny = true;

                        foreach ($nikMap as $nik => $node) {
                            if (!is_array($node)) {
                                continue;
                            }

                            $pick   = null;
                            $pickTs = -1;

                            if ($this->looksLikeRow($node)) {
                                if ($okJenis($node)) {
                                    $pick   = $node;
                                    $pickTs = strtotime((string) ($node['updated_at'] ?? $node['tanggal'] ?? '1970-01-01'));
                                }
                            } else {
                                foreach ($node as $pushId => $r) {
                                    if (!is_array($r) || !$okJenis($r)) {
                                        continue;
                                    }
                                    $ts = strtotime((string) ($r['updated_at'] ?? $r['tanggal'] ?? '1970-01-01'));
                                    if ($ts >= $pickTs) {
                                        $pickTs = $ts;
                                        $pick   = $r + ['_id' => (string) $pushId];
                                    }
                                }
                            }

                            if ($pick) {
                                $jb = $pick['jenis_bantuan'] ?? [];
                                if (!is_array($jb)) {
                                    $jb = ($jb !== '' ? [$jb] : []);
                                }
                                $pick['jenis_bantuan'] = $jb;
                                $pick['nik']           = (string) $nik;
                                $rows[]                = $pick;
                            }
                        }
                    }
                }
            }

            if (!$foundAny) {
                $all = $this->db->getReference('penerima')->getValue() ?? [];
                if (!is_array($all)) {
                    $all = [];
                }

                foreach ($all as $nik => $r) {
                    $tgl = $r['tanggal'] ?? null;
                    $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                    $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }
                    if ($bulan !== null && $bl !== $bulan) {
                        continue;
                    }

                    $jb = $r['jenis_bantuan'] ?? [];
                    if (!is_array($jb)) {
                        $jb = ($jb !== '' ? [$jb] : []);
                    }

                    $r['jenis_bantuan'] = $jb;

                    if (!$okJenis($r)) {
                        continue;
                    }

                    $r['nik'] = (string) $nik;
                    $rows[]   = $r;
                }
            }

            usort($rows, fn($a, $b) => strcmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? '')));
        }

        // SINKRONISASI: samakan data tampilan dengan profil utama "penerima/{nik}"
        if (!empty($rows)) {
            $profileCache = [];
            foreach ($rows as &$r) {
                if (!isset($r['nik'])) {
                    continue;
                }
                $nikKey = (string) $r['nik'];

                if (!array_key_exists($nikKey, $profileCache)) {
                    $snapProfil = $this->db->getReference("penerima/{$nikKey}")->getSnapshot();
                    $profileCache[$nikKey] = $snapProfil->exists()
                        ? (array) $snapProfil->getValue()
                        : null;
                }

                $profil = $profileCache[$nikKey] ?? null;
                if (!$profil) {
                    continue;
                }

                foreach (['nama', 'kecamatan', 'kelurahan', 'alamat', 'rtrw'] as $fld) {
                    if (isset($profil[$fld]) && $profil[$fld] !== '') {
                        $r[$fld] = $profil[$fld];
                    }
                }

                if (isset($profil['tanggal']) && $profil['tanggal'] !== '') {
                    $r['tanggal'] = $profil['tanggal'];
                }
            }
            unset($r);
        }

        $page   = LengthAwarePaginator::resolveCurrentPage();
        $total  = count($rows);
        $offset = max(0, ($page - 1) * $perPage);
        $pageRows = array_slice($rows, $offset, $perPage);

        $paginator = new LengthAwarePaginator(
            $pageRows,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $daftarJenis = $this->ambilSemuaJenis();
        if (empty($daftarJenis)) {
            $daftarJenis = ['Semua'];
        }

        return view('petugas.penerima.index', [
            'rows'        => $paginator,
            'qnik'        => $qnik,
            'tahun'       => $tahunRaw,
            'bulan'       => $bulanRaw,
            'daftarJenis' => $daftarJenis,
            'jenisAktif'  => $jenisParam,
        ]);
    }


    /* ======================= CREATE ======================= */
    public function create()
    {
        $jenis = $this->ambilSemuaJenis();
        return view('petugas.penerima.create', compact('jenis'));
    }

    /* =============== STORE: multi-entry per bulan =============== */
    public function store(Request $request)
    {
        $jbInput = $request->input('jenis_bantuan');
        if (is_string($jbInput)) {
            $request->merge(['jenis_bantuan' => [$jbInput]]);
        }

        $v = Validator::make($request->all(), [
            'nik'             => 'required|string|min:8|max:32',
            'nama'            => 'required|string|max:120',
            'alamat'          => 'nullable|string|max:255',
            'kecamatan'       => 'required|string|max:100',
            'kelurahan'       => 'required|string|max:100',
            'rtrw'            => 'nullable|string|max:15', // + RT/RW
            'jenis_bantuan'   => 'required|array|min:1',
            'jenis_bantuan.*' => 'string|max:120',
            'tanggal'         => 'nullable|date',
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $nik = trim((string) $request->input('nik'));

        $tanggal = $request->input('tanggal') ?: Carbon::now()->toDateString();
        $th      = (int) date('Y', strtotime($tanggal));
        $bl      = (int) date('n', strtotime($tanggal));

        $jenisArr = $request->input('jenis_bantuan', []);
        $jenisArr = array_values(array_unique(array_filter(array_map('strval', $jenisArr))));

        $existing = [];
        $snap     = $this->db->getReference("penerima/{$nik}")->getSnapshot();
        if ($snap->exists()) {
            $existing = (array) $snap->getValue();
        }

        $existingJenis = $existing['jenis_bantuan'] ?? [];
        if (!is_array($existingJenis)) {
            $existingJenis = ($existingJenis !== '' ? [$existingJenis] : []);
        }
        $jenisUnion = array_values(array_unique(array_merge($existingJenis, $jenisArr)));

        $profile = [
            'nama'          => (string) $request->input('nama'),
            'alamat'        => (string) $request->input('alamat', ''),
            'kecamatan'     => (string) $request->input('kecamatan'),
            'kelurahan'     => (string) $request->input('kelurahan', ''),
            'rtrw'          => (string) $request->input('rtrw', ''), // + RT/RW
            'jenis_bantuan' => $jenisUnion,
            'tanggal'       => $tanggal,
            'tahun'         => $th,
            'bulan'         => $bl,
        ];
        $this->db->getReference("penerima/{$nik}")->set($profile);

        $periodeData = [
            'nik'           => $nik,
            'nama'          => (string) ($profile['nama'] ?? ''),
            'kecamatan'     => (string) ($profile['kecamatan'] ?? ''),
            'kelurahan'     => (string) ($profile['kelurahan'] ?? ''),
            'rtrw'          => (string) ($profile['rtrw'] ?? ''), // + RT/RW
            'alamat'        => (string) ($profile['alamat'] ?? ''),
            'jenis_bantuan' => array_values(array_unique($jenisArr)),
            'tanggal'       => $tanggal,
            'tahun'         => $th,
            'bulan'         => $bl,
            'updated_at'    => Carbon::now()->toDateTimeString(),
        ];
        $ref = $this->db->getReference("penerima_periode/{$th}/{$bl}/{$nik}")->push();
        $id  = $ref->getKey() ?? Str::uuid()->toString();
        $ref->set($periodeData + ['id' => $id]);
        $this->db->getReference("riwayat_penerima/{$nik}/{$th}/{$bl}/{$id}")->set($periodeData);

        return redirect()
            ->route('petugas.penerima.index', ['tahun' => $th, 'bulan' => $bl])
            ->with('success', $snap->exists()
                ? 'Penerimaan baru untuk NIK ini berhasil dicatat.'
                : 'Penerima baru ditambahkan.');
    }

    /* =============== IMPORT CSV =============== */
    public function import(Request $request)
    {
        $v = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt',
        ]);

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $file = $request->file('file');
        $path = $file->getRealPath();

        if (!($handle = fopen($path, 'r'))) {
            return back()->with('error', 'File tidak bisa dibuka.');
        }

        $header = fgetcsv($handle, 0, ',');
        if ($header === false) {
            fclose($handle);
            return back()->with('error', 'File CSV kosong atau header tidak terbaca.');
        }

        $header = array_map(fn($h) => strtolower(trim($h)), $header);

        $col = [
            'nik'           => array_search('nik', $header),
            'nama'          => array_search('nama', $header),
            'kecamatan'     => array_search('kecamatan', $header),
            'kelurahan'     => array_search('kelurahan', $header),
            'alamat'        => array_search('alamat', $header),
            'rtrw'          => array_search('rtrw', $header), // + RT/RW (opsional)
            'tanggal'       => array_search('tanggal', $header),
            'jenis_bantuan' => array_search('jenis_bantuan', $header),
        ];

        foreach (['nik', 'nama', 'kecamatan', 'tanggal'] as $req) {
            if ($col[$req] === false) {
                fclose($handle);
                return back()->with('error', "Kolom '{$req}' tidak ditemukan di header CSV.");
            }
        }

        $imported = 0;

        while (($rowCsv = fgetcsv($handle, 0, ',')) !== false) {
            if (count(array_filter($rowCsv)) === 0) {
                continue;
            }

            $nik = trim($rowCsv[$col['nik']] ?? '');
            if ($nik === '') {
                continue;
            }

            $nama      = trim($rowCsv[$col['nama']] ?? '');
            $kecamatan = trim($rowCsv[$col['kecamatan']] ?? '');
            $kelurahan = $col['kelurahan'] !== false ? trim($rowCsv[$col['kelurahan']] ?? '') : '';
            $alamat    = $col['alamat'] !== false    ? trim($rowCsv[$col['alamat']] ?? '')    : '';
            $rtrw      = $col['rtrw'] !== false      ? trim($rowCsv[$col['rtrw']] ?? '')      : ''; // + RT/RW

            $tanggalRaw = trim($rowCsv[$col['tanggal']] ?? '');
            if ($tanggalRaw === '') {
                $tanggal = Carbon::now()->toDateString();
            } else {
                try {
                    $tanggal = Carbon::parse($tanggalRaw)->toDateString();
                } catch (\Throwable $e) {
                    $tanggal = Carbon::now()->toDateString();
                }
            }

            $th = (int) date('Y', strtotime($tanggal));
            $bl = (int) date('n', strtotime($tanggal));

            $jenisRaw = $col['jenis_bantuan'] !== false ? trim($rowCsv[$col['jenis_bantuan']] ?? '') : '';
            $jenisArr = [];
            if ($jenisRaw !== '') {
                $jenisArr = preg_split('/[;,\|]/', $jenisRaw);
                $jenisArr = array_values(array_unique(array_filter(array_map('trim', $jenisArr))));
            }

            $existing = [];
            $snap     = $this->db->getReference("penerima/{$nik}")->getSnapshot();
            if ($snap->exists()) {
                $existing = (array) $snap->getValue();
            }

            $existingJenis = $existing['jenis_bantuan'] ?? [];
            if (!is_array($existingJenis)) {
                $existingJenis = ($existingJenis !== '' ? [$existingJenis] : []);
            }

            $jenisUnion = array_values(array_unique(array_merge($existingJenis, $jenisArr)));

            $profile = [
                'nama'          => $nama !== '' ? $nama : (string) ($existing['nama'] ?? ''),
                'alamat'        => $alamat !== '' ? $alamat : (string) ($existing['alamat'] ?? ''),
                'kecamatan'     => $kecamatan !== '' ? $kecamatan : (string) ($existing['kecamatan'] ?? ''),
                'kelurahan'     => $kelurahan !== '' ? $kelurahan : (string) ($existing['kelurahan'] ?? ''),
                'rtrw'          => $rtrw !== '' ? $rtrw : (string) ($existing['rtrw'] ?? ''), // + RT/RW
                'jenis_bantuan' => $jenisUnion,
                'tanggal'       => $tanggal,
                'tahun'         => $th,
                'bulan'         => $bl,
            ];

            $this->db->getReference("penerima/{$nik}")->set($profile);

            $periodeData = [
                'nik'           => $nik,
                'nama'          => (string) ($profile['nama'] ?? ''),
                'kecamatan'     => (string) ($profile['kecamatan'] ?? ''),
                'kelurahan'     => (string) ($profile['kelurahan'] ?? ''),
                'rtrw'          => (string) ($profile['rtrw'] ?? ''), // + RT/RW
                'alamat'        => (string) ($profile['alamat'] ?? ''),
                'jenis_bantuan' => $jenisArr,
                'tanggal'       => $tanggal,
                'tahun'         => $th,
                'bulan'         => $bl,
                'updated_at'    => Carbon::now()->toDateTimeString(),
            ];

            $ref = $this->db->getReference("penerima_periode/{$th}/{$bl}/{$nik}")->push();
            $id  = $ref->getKey() ?? Str::uuid()->toString();
            $ref->set($periodeData + ['id' => $id]);

            $this->db->getReference("riwayat_penerima/{$nik}/{$th}/{$bl}/{$id}")
                ->set($periodeData);

            $imported++;
        }

        fclose($handle);

        return back()->with('success', "Import selesai. {$imported} baris berhasil diproses.");
    }

    /* ======================= SHOW ======================= */
    public function show(string $nik)
    {
        $nik  = (string) $nik;
        $snap = $this->db->getReference("penerima/{$nik}")->getSnapshot();

        if (!$snap->exists()) {
            return redirect()
                ->route('petugas.penerima.index')
                ->with('error', 'Data tidak ditemukan.');
        }

        $row        = (array) $snap->getValue();
        $row['nik'] = $nik;

        $currentJenis = $row['jenis_bantuan'] ?? [];
        if (!is_array($currentJenis)) {
            $currentJenis = $currentJenis !== '' ? [$currentJenis] : [];
        }

        $semuaJenis = $this->ambilSemuaJenis();
        $riwayat    = $this->db
            ->getReference("riwayat_penerima/{$nik}")
            ->getValue() ?? [];

        $rekapJenis = [];
        foreach ($semuaJenis as $j) {
            $rekapJenis[$j] = ['status' => false, 'periode' => []];
        }

        $bulanLabel = [
            1 => 'JAN','FEB','MAR','APR','MEI','JUN',
            'JUL','AGU','SEP','OKT','NOV','DES'
        ];

        $pushPeriode = function (string $jenis, int $th, int $bl) use (&$rekapJenis, $bulanLabel) {
            if ($jenis === '' || !isset($rekapJenis[$jenis])) {
                return;
            }
            $rekapJenis[$jenis]['status'] = true;
            if ($th > 0 && $bl >= 1 && $bl <= 12) {
                $rekapJenis[$jenis]['periode'][] = $bulanLabel[$bl] . ' ' . $th;
            }
        };

        $kelurahanFromHistory = null;
        $rtrwFromHistory      = null; // + RT/RW fallback

        if (is_array($riwayat) && !empty($riwayat)) {
            foreach ($riwayat as $thKey => $months) {
                if (!is_array($months)) {
                    continue;
                }
                $th = (int) $thKey;

                foreach ($months as $blKey => $entries) {
                    $bl = (int) $blKey;
                    if (!is_array($entries)) {
                        continue;
                    }

                    if ($this->looksLikeRow($entries)) {
                        if ($kelurahanFromHistory === null) {
                            $tmpKel = trim((string)($entries['kelurahan'] ?? ''));
                            if ($tmpKel !== '') {
                                $kelurahanFromHistory = $tmpKel;
                            }
                        }
                        if ($rtrwFromHistory === null) {
                            $tmpRt = trim((string)($entries['rtrw'] ?? ''));
                            if ($tmpRt !== '') {
                                $rtrwFromHistory = $tmpRt;
                            }
                        }

                        $jb = $entries['jenis_bantuan'] ?? [];
                        if (!is_array($jb)) {
                            $jb = ($jb !== '' ? [$jb] : []);
                        }
                        foreach ($jb as $j) {
                            $pushPeriode((string) $j, $th, $bl);
                        }
                    } else {
                        foreach ($entries as $id => $r) {
                            if (!is_array($r)) {
                                continue;
                            }

                            if ($kelurahanFromHistory === null) {
                                $tmpKel = trim((string)($r['kelurahan'] ?? ''));
                                if ($tmpKel !== '') {
                                    $kelurahanFromHistory = $tmpKel;
                                }
                            }
                            if ($rtrwFromHistory === null) {
                                $tmpRt = trim((string)($r['rtrw'] ?? ''));
                                if ($tmpRt !== '') {
                                    $rtrwFromHistory = $tmpRt;
                                }
                            }

                            $jb = $r['jenis_bantuan'] ?? [];
                            if (!is_array($jb)) {
                                $jb = ($jb !== '' ? [$jb] : []);
                            }
                            foreach ($jb as $j) {
                                $pushPeriode((string) $j, $th, $bl);
                            }
                        }
                    }
                }
            }
        } else {
            $tgl = $row['tanggal'] ?? null;
            $th  = $tgl ? (int) date('Y', strtotime($tgl)) : ($row['tahun'] ?? null);
            $bl  = $tgl ? (int) date('n', strtotime($tgl)) : ($row['bulan'] ?? null);

            foreach ($currentJenis as $j) {
                if ($th && $bl) {
                    $pushPeriode((string) $j, (int) $th, (int) $bl);
                }
            }
        }

        foreach ($rekapJenis as $j => &$v) {
            $v['periode'] = array_values(array_unique($v['periode']));
        }
        unset($v);

        if (
            (!isset($row['kelurahan']) || trim((string)$row['kelurahan']) === '')
            && $kelurahanFromHistory !== null
        ) {
            $row['kelurahan'] = $kelurahanFromHistory;
        }

        // + RT/RW: jika profil utama belum punya, ambil dari riwayat
        if (
            (!isset($row['rtrw']) || trim((string)$row['rtrw']) === '')
            && $rtrwFromHistory !== null
        ) {
            $row['rtrw'] = $rtrwFromHistory;
        }

        return view('petugas.penerima.show', compact('row', 'rekapJenis'));
    }

    /* ======================= EDIT/UPDATE ======================= */
    public function edit(string $nik)
    {
        $nik  = (string) $nik;
        $snap = $this->db->getReference("penerima/{$nik}")->getSnapshot();

        if (!$snap->exists()) {
            return redirect()->route('petugas.penerima.index')->with('error', 'Data tidak ditemukan.');
        }

        $row        = $snap->getValue();
        $row['nik'] = $nik;

        if (isset($row['jenis_bantuan']) && !is_array($row['jenis_bantuan'])) {
            $row['jenis_bantuan'] = $row['jenis_bantuan'] !== '' ? [$row['jenis_bantuan']] : [];
        }

        $jenis = $this->ambilSemuaJenis();

        return view('petugas.penerima.edit', compact('row', 'jenis'));
    }

    public function update(Request $request, string $nik)
    {
        $nik = (string) $nik;

        $jbInput = $request->input('jenis_bantuan');
        if (is_string($jbInput)) {
            $request->merge(['jenis_bantuan' => [$jbInput]]);
        }

        $v = Validator::make($request->all(), [
          'nama'            => 'required|string|max:120',
          'alamat'          => 'nullable|string|max:255',
          'kecamatan'       => 'required|string|max:100',
          'kelurahan'       => 'required|string|max:100',
          'rtrw'            => 'nullable|string|max:15', // + RT/RW
          'jenis_bantuan'   => 'required|array|min:1',
          'jenis_bantuan.*' => 'string|max:120',
          'tanggal'         => 'nullable|date',
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $snap = $this->db->getReference("penerima/{$nik}")->getSnapshot();
        if (!$snap->exists()) {
            return redirect()->route('petugas.penerima.index')->with('error', 'Data tidak ditemukan.');
        }

        $existing = (array) $snap->getValue();

        $prevTanggal = $existing['tanggal'] ?? null;
        $prevTh      = $prevTanggal ? (int) date('Y', strtotime($prevTanggal)) : (int) ($existing['tahun'] ?? 0);
        $prevBl      = $prevTanggal ? (int) date('n', strtotime($prevTanggal)) : (int) ($existing['bulan'] ?? 0);
        $prevJenis   = $existing['jenis_bantuan'] ?? [];
        if (!is_array($prevJenis)) {
            $prevJenis = ($prevJenis !== '' ? [$prevJenis] : []);
        }

        $tanggal = $request->input('tanggal') ?: ($existing['tanggal'] ?? Carbon::now()->toDateString());
        $th      = (int) date('Y', strtotime($tanggal));
        $bl      = (int) date('n', strtotime($tanggal));

        $jenisArr = $request->input('jenis_bantuan', []);
        $jenisArr = array_values(array_unique(array_filter(array_map('strval', $jenisArr))));

        $prevPath   = "penerima_periode/{$prevTh}/{$prevBl}/{$nik}";
        $existsPrev = ($prevTh && $prevBl)
            ? $this->db->getReference($prevPath)->getSnapshot()->exists()
            : false;

        if ($prevTh && $prevBl && !$existsPrev) {
            $periodeDataPrev = [
                'nik'           => $nik,
                'nama'          => (string) ($existing['nama'] ?? ''),
                'kecamatan'     => (string) ($existing['kecamatan'] ?? ''),
                'kelurahan'     => (string) ($existing['kelurahan'] ?? ''),
                'rtrw'          => (string) ($existing['rtrw'] ?? ''), // + RT/RW
                'alamat'        => (string) ($existing['alamat'] ?? ''),
                'jenis_bantuan' => array_values(array_unique($prevJenis)),
                'tanggal'       => sprintf('%04d-%02d-01', $prevTh, $prevBl),
                'tahun'         => $prevTh,
                'bulan'         => $prevBl,
                'updated_at'    => Carbon::now()->toDateTimeString(),
            ];
            $refPrev = $this->db->getReference($prevPath)->push();
            $idPrev  = $refPrev->getKey() ?? Str::uuid()->toString();
            $refPrev->set($periodeDataPrev + ['id' => $idPrev]);
            $this->db->getReference("riwayat_penerima/{$nik}/{$prevTh}/{$prevBl}/{$idPrev}")
                ->set($periodeDataPrev);
        }

        $unionJenis = array_values(array_unique(array_merge($prevJenis, $jenisArr)));

        // RT/RW: jangan timpa data lama kalau user kosongkan input
        $newRtrw = $request->input('rtrw', '');
        $finalRtrw = trim((string)$newRtrw) !== ''
            ? (string)$newRtrw
            : (string)($existing['rtrw'] ?? '');

        $profile = [
            'nama'          => (string) $request->input('nama'),
            'alamat'        => (string) $request->input('alamat', ''),
            'kecamatan'     => (string) $request->input('kecamatan'),
            'kelurahan'     => (string) $request->input('kelurahan', ''),
            'rtrw'          => $finalRtrw, // + RT/RW
            'jenis_bantuan' => $unionJenis,
            'tanggal'       => $tanggal,
            'tahun'         => $th,
            'bulan'         => $bl,
        ];
        $this->db->getReference("penerima/{$nik}")->update($profile);

        $periodeData = [
            'nik'           => $nik,
            'nama'          => (string) ($profile['nama'] ?? ''),
            'kecamatan'     => (string) ($profile['kecamatan'] ?? ''),
            'kelurahan'     => (string) ($profile['kelurahan'] ?? ''),
            'rtrw'          => (string) ($profile['rtrw'] ?? ''), // + RT/RW
            'alamat'        => (string) ($profile['alamat'] ?? ''),
            'jenis_bantuan' => array_values(array_unique($jenisArr)),
            'tanggal'       => $tanggal,
            'tahun'         => $th,
            'bulan'         => $bl,
            'updated_at'    => Carbon::now()->toDateTimeString(),
        ];
        $ref = $this->db->getReference("penerima_periode/{$th}/{$bl}/{$nik}")->push();
        $id  = $ref->getKey() ?? Str::uuid()->toString();
        $ref->set($periodeData + ['id' => $id]);
        $this->db->getReference("riwayat_penerima/{$nik}/{$th}/{$bl}/{$id}")->set($periodeData);

        return redirect()->route('petugas.penerima.index', ['tahun' => $th, 'bulan' => $bl])
            ->with('success', 'Penerima berhasil diupdate.');
    }

    /* ======================= DELETE ======================= */
    public function destroy(string $nik)
    {
        $nik = (string) $nik;
        $this->db->getReference("penerima/{$nik}")->remove();
        $this->hapusSemuaPeriodeNik($nik);
        return back()->with('success', 'Data penerima dihapus.');
    }

    /* ======================= CETAK ======================= */
    public function cetak(Request $request)
    {
        $qnik = trim($request->query('nik', $request->query('q', '')));

        $now      = Carbon::now();
        $tahunRaw = (string) $request->query('tahun', $now->year);
        $bulanRaw = (string) $request->query('bulan', $now->month);

        $isTahunAll = (strtolower($tahunRaw) === 'semua');
        $isBulanAll = (strtolower($bulanRaw) === 'semua');

        $tahun = $isTahunAll ? null : (int) $tahunRaw;
        $bulan = $isBulanAll ? null : (int) $bulanRaw;

        $jenisParam  = (string) $request->query('jenis', 'Semua');
        $jenisFilter = strtolower(trim($jenisParam));

        $rows = [];

        if ($qnik !== '') {
            $root = $this->db->getReference('penerima_periode')->getValue();
            $seen = [];

            if (is_array($root)) {
                foreach ($root as $thKey => $yearNode) {
                    if (!is_array($yearNode)) {
                        continue;
                    }
                    $th = (int) $thKey;

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }

                    foreach ($yearNode as $blKey => $nikMap) {
                        if (!is_array($nikMap)) {
                            continue;
                        }
                        $bl = (int) $blKey;

                        if ($bulan !== null && $bl !== $bulan) {
                            continue;
                        }

                        foreach ($nikMap as $nikKey => $node) {
                            if (stripos((string) $nikKey, $qnik) === false) {
                                continue;
                            }
                            if (!is_array($node)) {
                                continue;
                            }

                            $pick   = null;
                            $pickTs = -1;

                            if ($this->looksLikeRow($node)) {
                                $pick   = $node;
                                $pickTs = strtotime((string) ($node['updated_at'] ?? $node['tanggal'] ?? '1970-01-01'));
                            } else {
                                foreach ($node as $pushId => $r) {
                                    if (!is_array($r)) {
                                        continue;
                                    }
                                    $ts = strtotime((string) ($r['updated_at'] ?? $r['tanggal'] ?? '1970-01-01'));
                                    if ($ts >= $pickTs) {
                                        $pickTs = $ts;
                                        $pick   = $r + ['_id' => (string) $pushId];
                                    }
                                }
                            }

                            if ($pick) {
                                $jb = $pick['jenis_bantuan'] ?? [];
                                if (!is_array($jb)) {
                                    $jb = ($jb !== '' ? [$jb] : []);
                                }
                                $pick['jenis_bantuan'] = $jb;
                                $pick['nik']           = (string) $nikKey;
                                $pick['tahun']         = $th;
                                $pick['bulan']         = $bl;
                                $rows[]                = $pick;
                                $seen[$nikKey . '#' . $th . '-' . $bl] = true;
                            }
                        }
                    }
                }
            }

            $all = $this->db->getReference('penerima')->getValue() ?? [];
            if (is_array($all)) {
                foreach ($all as $nik => $r) {
                    if (stripos((string) $nik, $qnik) === false) {
                        continue;
                    }

                    $tgl = $r['tanggal'] ?? null;
                    $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                    $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }
                    if ($bulan !== null && $bl !== $bulan) {
                        continue;
                    }

                    $sig = $nik . '#' . $th . '-' . $bl;
                    if ($th && $bl && isset($seen[$sig])) {
                        continue;
                    }

                    $jb = $r['jenis_bantuan'] ?? [];
                    if (!is_array($jb)) {
                        $jb = ($jb !== '' ? [$jb] : []);
                    }
                    $r['jenis_bantuan'] = $jb;
                    $r['nik']           = (string) $nik;
                    $r['tahun']         = $th;
                    $r['bulan']         = $bl;
                    $rows[]             = $r;
                }
            }

            usort($rows, function ($a, $b) {
                $ta = strtotime((string) ($a['updated_at'] ?? $a['tanggal'] ?? '1970-01-01'));
                $tb = strtotime((string) ($b['updated_at'] ?? $b['tanggal'] ?? '1970-01-01'));
                if ($ta === $tb) {
                    return strcmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? ''));
                }
                return $tb <=> $ta;
            });
        } else {
            $rootPeriode = $this->db->getReference('penerima_periode')->getValue() ?? [];
            $foundAny    = false;

            $okJenis = function (array $r) use ($jenisFilter): bool {
                if ($jenisFilter === '' || $jenisFilter === 'semua') {
                    return true;
                }
                $jb = $r['jenis_bantuan'] ?? [];
                if (!is_array($jb)) {
                    $jb = ($jb !== '' ? [$jb] : []);
                }
                foreach ($jb as $j) {
                    if (strtolower((string) $j) === $jenisFilter) {
                        return true;
                    }
                }
                return false;
            };

            if (is_array($rootPeriode) && !empty($rootPeriode)) {
                foreach ($rootPeriode as $thKey => $months) {
                    if (!is_array($months)) {
                        continue;
                    }
                    $th = (int) $thKey;

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }

                    foreach ($months as $blKey => $nikMap) {
                        if (!is_array($nikMap)) {
                            continue;
                        }
                        $bl = (int) $blKey;

                        if ($bulan !== null && $bl !== $bulan) {
                            continue;
                        }

                        $foundAny = true;

                        foreach ($nikMap as $nik => $node) {
                            if (!is_array($node)) {
                                continue;
                            }

                            $pick   = null;
                            $pickTs = -1;

                            if ($this->looksLikeRow($node)) {
                                if ($okJenis($node)) {
                                    $pick   = $node;
                                    $pickTs = strtotime((string) ($node['updated_at'] ?? $node['tanggal'] ?? '1970-01-01'));
                                }
                            } else {
                                foreach ($node as $pushId => $r) {
                                    if (!is_array($r) || !$okJenis($r)) {
                                        continue;
                                    }
                                    $ts = strtotime((string) ($r['updated_at'] ?? $r['tanggal'] ?? '1970-01-01'));
                                    if ($ts >= $pickTs) {
                                        $pickTs = $ts;
                                        $pick   = $r + ['_id' => (string) $pushId];
                                    }
                                }
                            }

                            if ($pick) {
                                $jb = $pick['jenis_bantuan'] ?? [];
                                if (!is_array($jb)) {
                                    $jb = ($jb !== '' ? [$jb] : []);
                                }
                                $pick['jenis_bantuan'] = $jb;
                                $pick['nik']           = (string) $nik;
                                $rows[]                = $pick;
                            }
                        }
                    }
                }
            }

            if (!$foundAny) {
                $all = $this->db->getReference('penerima')->getValue() ?? [];
                if (!is_array($all)) {
                    $all = [];
                }

                foreach ($all as $nik => $r) {
                    $tgl = $r['tanggal'] ?? null;
                    $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                    $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));

                    if ($tahun !== null && $th !== $tahun) {
                        continue;
                    }
                    if ($bulan !== null && $bl !== $bulan) {
                        continue;
                    }

                    $jb = $r['jenis_bantuan'] ?? [];
                    if (!is_array($jb)) {
                        $jb = ($jb !== '' ? [$jb] : []);
                    }

                    if ($jenisFilter !== '' && $jenisFilter !== 'semua') {
                        $match = false;
                        foreach ($jb as $j) {
                            if (strtolower((string) $j) === $jenisFilter) {
                                $match = true;
                                break;
                            }
                        }
                        if (!$match) {
                            continue;
                        }
                    }

                    $r['jenis_bantuan'] = $jb;
                    $r['nik']           = (string) $nik;
                    $rows[]             = $r;
                }
            }

            usort($rows, fn($a, $b) => strcmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? '')));
        }

        // SINKRONISASI DENGAN PROFIL UTAMA untuk keperluan CETAK (+ rtrw)
        if (!empty($rows)) {
            $profileCache = [];
            foreach ($rows as &$r) {
                if (!isset($r['nik'])) {
                    continue;
                }
                $nikKey = (string) $r['nik'];

                if (!array_key_exists($nikKey, $profileCache)) {
                    $snapProfil = $this->db->getReference("penerima/{$nikKey}")->getSnapshot();
                    $profileCache[$nikKey] = $snapProfil->exists()
                        ? (array) $snapProfil->getValue()
                        : null;
                }

                $profil = $profileCache[$nikKey] ?? null;
                if (!$profil) {
                    continue;
                }

                foreach (['nama', 'kecamatan', 'kelurahan', 'alamat', 'rtrw'] as $fld) {
                    if (isset($profil[$fld]) && $profil[$fld] !== '') {
                        $r[$fld] = $profil[$fld];
                    }
                }

                if (isset($profil['tanggal']) && $profil['tanggal'] !== '') {
                    $r['tanggal'] = $profil['tanggal'];
                }
            }
            unset($r);
        }

        $normalizedRows = [];
        foreach ($rows as $row) {
            $n = [];
            foreach ($row as $key => $value) {
                if (is_array($value)) {
                    $value = implode(', ', array_map('strval', $value));
                } elseif (is_bool($value)) {
                    $value = $value ? '1' : '0';
                } elseif ($value === null) {
                    $value = '';
                } elseif (!is_scalar($value)) {
                    $value = (string) json_encode($value);
                } else {
                    $value = (string) $value;
                }
                $n[$key] = $value;
            }
            $normalizedRows[] = $n;
        }
        $rows = $normalizedRows;

        $html = view('petugas.penerima.cetak', [
            'rows'  => $rows,
            'tahun' => $tahunRaw,
            'bulan' => $bulanRaw,
            'qnik'  => $qnik,
            'jenis' => $jenisParam,
        ])->render();

        $opt = (new Options())
            ->set('isHtml5ParserEnabled', true)
            ->set('isRemoteEnabled', true)
            ->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $filename = sprintf(
            'penerima-%s-%s.pdf',
            $isTahunAll ? 'semua' : $tahunRaw,
            $isBulanAll ? 'semua' : $bulanRaw
        );

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /* ======================= STATS ======================= */
    public function stats(Request $request)
    {
        $now   = Carbon::now();
        $tahun = (int) $request->query('tahun', $now->year);
        $bulan = (int) $request->query('bulan', $now->month);
        $jenisFilter = trim((string) ($request->query('jenis', $request->query('jenis_bantuan', ''))));

        $nikSetPerBulan = array_fill(1, 12, []);
        $perKec         = [];
        $jenisUnikTahun = [];

        $yearNode = $this->db->getReference("penerima_periode/{$tahun}")->getValue();

        $matchJenis = function (array $r) use ($jenisFilter): bool {
            if ($jenisFilter === '') {
                return true;
            }
            $jb = $r['jenis_bantuan'] ?? [];
            if (!is_array($jb)) {
                $jb = ($jb !== '' ? [$jb] : []);
            }
            foreach ($jb as $j) {
                if ((string) $j === $jenisFilter) {
                    return true;
                }
            }
            return false;
        };

        if (is_array($yearNode) && !empty($yearNode)) {
            foreach ($yearNode as $blKey => $nikMap) {
                $bl = (int) $blKey;
                if (!is_array($nikMap)) {
                    continue;
                }

                foreach ($nikMap as $nik => $node) {
                    if (!is_array($node)) {
                        continue;
                    }

                    if ($this->looksLikeRow($node)) {
                        $r = $node;
                        if (!$matchJenis($r)) {
                            continue;
                        }
                        $nikSetPerBulan[$bl][(string) $nik] = true;
                        $kec = trim((string) ($r['kecamatan'] ?? ''));
                        if ($kec !== '' && $bl === $bulan) {
                            $perKec[$kec] = ($perKec[$kec] ?? 0) + 1;
                        }
                        $jb = $r['jenis_bantuan'] ?? [];
                        if (!is_array($jb)) {
                            $jb = ($jb !== '' ? [$jb] : []);
                        }
                        foreach ($jb as $j) {
                            $jenisUnikTahun[(string) $j] = true;
                        }
                        continue;
                    }

                    $picked   = null;
                    $pickedTs = -1;
                    foreach ($node as $id => $r) {
                        if (!is_array($r) || !$matchJenis($r)) {
                            continue;
                        }
                        $ts = strtotime((string) ($r['updated_at'] ?? $r['tanggal'] ?? '1970-01-01'));
                        if ($ts >= $pickedTs) {
                            $pickedTs = $ts;
                            $picked   = $r;
                        }
                    }
                    if ($picked) {
                        $nikSetPerBulan[$bl][(string) $nik] = true;
                        $kec = trim((string) ($picked['kecamatan'] ?? ''));
                        if ($kec !== '' && $bl === $bulan) {
                            $perKec[$kec] = ($perKec[$kec] ?? 0) + 1;
                        }
                        $jb = $picked['jenis_bantuan'] ?? [];
                        if (!is_array($jb)) {
                            $jb = ($jb !== '' ? [$jb] : []);
                        }
                        foreach ($jb as $j) {
                            $jenisUnikTahun[(string) $j] = true;
                        }
                    }
                }
            }
        } else {
            $all = $this->db->getReference('penerima')->getValue() ?? [];
            if (!is_array($all)) {
                $all = [];
            }

            foreach ($all as $nik => $r) {
                $tgl = $r['tanggal'] ?? null;
                $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));
                if ($th !== $tahun) {
                    continue;
                }

                if (!$matchJenis((array) $r)) {
                    continue;
                }

                $nikSetPerBulan[$bl][(string) $nik] = true;
                $kec = trim((string) ($r['kecamatan'] ?? ''));
                if ($kec !== '' && $bl === $bulan) {
                    $perKec[$kec] = ($perKec[$kec] ?? 0) + 1;
                }

                $jb = $r['jenis_bantuan'] ?? [];
                if (!is_array($jb)) {
                    $jb = ($jb !== '' ? [$jb] : []);
                }
                foreach ($jb as $j) {
                    $jenisUnikTahun[(string) $j] = true;
                }
            }
        }

        $trendOut   = [];
        $totalTahun = 0;
        for ($m = 1; $m <= 12; $m++) {
            $count        = (int) count($nikSetPerBulan[$m]);
            $trendOut[]   = $count;
            $totalTahun  += $count;
        }
        $totalBulan = (int) count($nikSetPerBulan[$bulan]);

        return response()->json([
            'tahun'         => $tahun,
            'bulan'         => $bulan,
            'total_tahun'   => $totalTahun,
            'total_bulan'   => $totalBulan,
            'trend'         => $trendOut,
            'per_kecamatan' => $perKec,
            'jenis_aktif'   => (int) count($jenisUnikTahun),
        ]);
    }

    /* ======================= HELPERS ======================= */

    private function hapusSemuaPeriodeNik(string $nik): void
    {
        $root = $this->db->getReference('penerima_periode')->getValue() ?? [];
        if (is_array($root)) {
            foreach ($root as $th => $months) {
                if (!is_array($months)) {
                    continue;
                }
                foreach ($months as $bl => $listNik) {
                    if (is_array($listNik) && array_key_exists($nik, $listNik)) {
                        $this->db->getReference("penerima_periode/{$th}/{$bl}/{$nik}")->remove();
                    }
                }
            }
        }
        $this->db->getReference("riwayat_penerima/{$nik}")->remove();
    }

    private function ambilSemuaJenis(): array
    {
        $outSet = [];

        $list = $this->db->getReference('jenis_bantuan')->getValue() ?? [];
        if (is_array($list)) {
            foreach ($list as $id => $val) {
                $name = is_array($val) ? (string) ($val['nama'] ?? '') : (string) $val;
                $name = trim($name);
                if ($name !== '') {
                    $outSet[$name] = true;
                }
            }
        }

        foreach (['jenis', 'master_jenis'] as $node) {
            $val = $this->db->getReference($node)->getValue() ?? [];
            if (!is_array($val)) {
                continue;
            }
            foreach ($val as $item) {
                if (is_array($item)) {
                    $n = trim((string) ($item['nama'] ?? $item['name'] ?? ''));
                    if ($n !== '') {
                        $outSet[$n] = true;
                    }
                } else {
                    $n = trim((string) $item);
                    if ($n !== '') {
                        $outSet[$n] = true;
                    }
                }
            }
        }

        $out = array_keys($outSet);
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);

        return $out;
    }

    private function looksLikeRow(array $r): bool
    {
        $hasIdent = isset($r['nik']) || isset($r['no_kk']) || isset($r['nama']);
        $hasDimen = isset($r['jenis_bantuan']) || isset($r['kecamatan']) || isset($r['kelurahan']);
        $hasTime  = isset($r['tanggal']) || isset($r['created_at']) || isset($r['tgl_input']) ||
                    isset($r['tahun'])   || isset($r['bulan'])      || isset($r['timestamp']) ||
                    isset($r['registered_at']);
        return ($hasIdent || $hasDimen || $hasTime) && is_array($r);
    }
}
