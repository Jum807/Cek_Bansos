<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Kreait\Firebase\Factory;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /** @var \Kreait\Firebase\Database */
    protected $db;

    public function __construct()
    {
        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');
        $envJson = env('FIREBASE_CREDENTIALS_JSON');

        if ($envJson) {
            $factory = $factory->withServiceAccount(json_decode($envJson, true));
        } elseif ($envPath) {
            $isAbs  = fn (string $p) => str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p);
            $cred   = $isAbs($envPath) ? $envPath : base_path($envPath);
            $factory = $factory->withServiceAccount($cred);
        }

        if (env('FIREBASE_DATABASE_URL')) {
            $factory = $factory->withDatabaseUri(env('FIREBASE_DATABASE_URL'));
        }

        $this->db = $factory->createDatabase();
    }

    /* ================== Helpers umum ================== */

    private function toText($v): string
    {
        if ($v === null) return '-';
        if (is_scalar($v)) return (string) $v;
        return '-';
    }

    private function extractKecamatan(array $r): string
    {
        $candidates = [
            'kecamatan', 'kecamatan_nama', 'kec', 'kec_nama',
            'alamat.kecamatan', 'alamat.kec', 'alamat_kecamatan',
            'lokasi.kecamatan', 'domisili.kecamatan', 'wilayah.kecamatan', 'wilayah.kec',
            'address.kecamatan', 'address.district', 'district', 'district_name',
            'kecamatan.name', 'kecamatan.nama', 'kec.name', 'kec.nama',
            'area.kecamatan', 'area.district', 'tempat.kecamatan', 'tempat_domisili.kecamatan',
        ];
        foreach ($candidates as $path) {
            $v = data_get($r, $path);
            if (is_string($v) && trim($v) !== '') {
                return $v;
            }
        }

        foreach (['alamat', 'address', 'lokasi', 'domisili.alamat'] as $path) {
            $s = data_get($r, $path);
            if (is_string($s) && ($s = trim($s)) !== '') {
                $parts = preg_split('/[,|-]/', $s);
                if ($parts && trim($parts[0]) !== '') {
                    return trim($parts[0]);
                }
            }
        }

        $stack = [$r];
        while ($stack) {
            $cur = array_pop($stack);
            foreach ($cur as $k => $v) {
                if (is_array($v)) {
                    $stack[] = $v;
                    continue;
                }
                $key = is_string($k) ? strtolower($k) : '';
                if ($key === '') continue;
                if (str_contains($key, 'keterangan')) continue;

                if (preg_match('/(^|[_\.\-])kecamatan($|[_\.\-])|^kec($|[_\.\-])/i', $key)) {
                    $s = is_scalar($v) ? (string) $v : '';
                    if (trim($s) !== '') return $s;
                }

                if (in_array($key, ['district', 'district_name', 'kecid', 'kecamatan_id'], true) && is_scalar($v)) {
                    return (string) $v;
                }
            }
        }

        return '';
    }

    private function canonKecKey(string $name): string
    {
        $t = str_replace("\xC2\xA0", ' ', $name);
        $t = preg_replace('/\s+/', ' ', trim($t));
        $t = preg_replace('/^(kec(\.)?|kecamatan)\s+/i', '', $t);
        $t = preg_replace('/^(kab(\.)?|kabupaten|kota)\s+/i', '', $t);
        return mb_strtolower($t);
    }

    private function prettyKecLabel(string $name): string
    {
        $t = str_replace("\xC2\xA0", ' ', $name);
        $t = preg_replace('/\s+/', ' ', trim($t));
        $t = preg_replace('/^(kec(\.)?|kecamatan)\s+/i', '', $t);
        $t = preg_replace('/^(kab(\.)?|kabupaten|kota)\s+/i', '', $t);
        if (function_exists('mb_convert_case')) {
            $t = mb_convert_case($t, MB_CASE_TITLE, 'UTF-8');
        } else {
            $t = ucwords($t);
        }
        return $t === '' ? 'Tidak Diketahui' : $t;
    }

    /* ================== Helpers jenis bantuan ================== */

    private function jenisToArray($v): array
    {
        $out = [];

        $pushParts = function (string $s) use (&$out) {
            $parts = preg_split('/[;,]+/', $s);
            foreach ($parts as $p) {
                $p = trim($p);
                if ($p === '') continue;
                $out[strtolower($p)] = $p;
            }
        };

        if (is_array($v)) {
            $stack = [$v];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $x) {
                    if (is_array($x)) {
                        $stack[] = $x;
                        continue;
                    }
                    if (!is_scalar($x)) continue;
                    $s = trim((string) $x);
                    if ($s === '') continue;
                    $pushParts($s);
                }
            }
        } else {
            $s = trim((string) $v);
            if ($s !== '') {
                $pushParts($s);
            }
        }

        return array_values($out);
    }

    private function jenisMatchesFilter(array $list, string $filter): bool
    {
        if ($filter === '' || $filter === 'semua') return true;
        $filter = strtolower($filter);

        foreach ($list as $j) {
            if (strtolower(trim((string) $j)) === $filter) return true;
        }
        return false;
    }

    private function getJenisForNik(string $nik, array $payload = []): array
    {
        $jenis = $this->jenisToArray($payload['jenis_bantuan'] ?? $payload['jenis'] ?? []);

        if ($jenis) {
            return $jenis;
        }

        try {
            $profil = $this->db->getReference('penerima/' . $nik)->getValue() ?? [];
            if (is_array($profil)) {
                $jenis = $this->jenisToArray($profil['jenis_bantuan'] ?? $profil['jenis'] ?? []);
            }
        } catch (\Throwable $e) {

        }

        return $jenis;
    }

    /* ================== Action utama ================== */

    public function index(Request $request)
    {
        // hanya petugas
        if (Session::has('role') && Session::get('role') !== 'petugas') {
            return redirect('/login')->with('error', 'Akses ditolak!');
        }

        $tz  = 'Asia/Makassar';
        $now = Carbon::now($tz);

        $tahun       = (int) $request->input('tahun', $now->year);
        $jenisParam  = (string) $request->input('jenis', 'Semua');
        $jenisFilter = strtolower(trim($jenisParam));
        $trend      = array_fill(1, 12, 0);
        $perKecMap  = []; // [key => ['label'=>..., 'count'=>...]]
        $totalTahun = 0;

        // ======== sumber utama: penerima_periode/{tahun} ========
        try {
            $ppYear = $this->db->getReference("penerima_periode/{$tahun}")->getValue();
        } catch (\Throwable $e) {
            $ppYear = null;
        }

        if (is_array($ppYear) && !empty($ppYear)) {
            foreach ($ppYear as $blKey => $listNik) {
                $bl = (int) $blKey;
                if (!is_array($listNik)) continue;

                foreach ($listNik as $nik => $r) {
                    if (!is_array($r)) $r = [];
                    $jenisList = $this->getJenisForNik((string) $nik, $r);
                    if (!$this->jenisMatchesFilter($jenisList, $jenisFilter)) {
                        continue;
                    }

                    $totalTahun++;
                    if ($bl >= 1 && $bl <= 12) {
                        $trend[$bl] = ($trend[$bl] ?? 0) + 1;
                    }

                    $kecRaw = $this->extractKecamatan($r);
                    $key    = $this->canonKecKey($kecRaw);
                    if ($key === '') $key = 'tidak-diketahui';
                    $label  = $this->prettyKecLabel($kecRaw);

                    if (!isset($perKecMap[$key])) {
                        $perKecMap[$key] = ['label' => $label, 'count' => 1];
                    } else {
                        $perKecMap[$key]['count']++;
                        if (mb_strlen($label) > mb_strlen($perKecMap[$key]['label'])) {
                            $perKecMap[$key]['label'] = $label;
                        }
                    }
                }
            }
        } else {
            try {
                $all = $this->db->getReference('penerima')->getValue() ?? [];
            } catch (\Throwable $e) {
                $all = [];
            }
            if (!is_array($all)) $all = [];

            foreach ($all as $nik => $r) {
                if (!is_array($r)) continue;

                $tgl = $r['tanggal'] ?? null;
                $th  = (int) ($r['tahun'] ?? ($tgl ? (int) date('Y', strtotime((string) $tgl)) : 0));
                $bl  = (int) ($r['bulan'] ?? ($tgl ? (int) date('n', strtotime((string) $tgl)) : 0));
                if ($th !== $tahun) continue;

                $jenisList = $this->jenisToArray($r['jenis_bantuan'] ?? $r['jenis'] ?? []);
                if (!$this->jenisMatchesFilter($jenisList, $jenisFilter)) {
                    continue;
                }

                $totalTahun++;
                if ($bl >= 1 && $bl <= 12) {
                    $trend[$bl] = ($trend[$bl] ?? 0) + 1;
                }

                $kecRaw = $this->extractKecamatan($r);
                $key    = $this->canonKecKey($kecRaw);
                if ($key === '') $key = 'tidak-diketahui';
                $label  = $this->prettyKecLabel($kecRaw);

                if (!isset($perKecMap[$key])) {
                    $perKecMap[$key] = ['label' => $label, 'count' => 1];
                } else {
                    $perKecMap[$key]['count']++;
                    if (mb_strlen($label) > mb_strlen($perKecMap[$key]['label'])) {
                        $perKecMap[$key]['label'] = $label;
                    }
                }
            }
        }

        // ========== siapkan data chart ==========
        uasort($perKecMap, fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));
        $chartKec = [
            'labels' => array_values(array_column($perKecMap, 'label')),
            'data'   => array_values(array_column($perKecMap, 'count')),
        ];

        $bulanLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $chartTrenBulanan = [
            'labels' => $bulanLabels,
            'data'   => array_values(array_map('intval', $trend)),
        ];
        $jenisAktif = $this->countJenisAktifFromMaster();
        if ($jenisAktif === null) {
            $distinct = [];
            if (is_array($ppYear)) {
                foreach ($ppYear as $listNik) {
                    if (!is_array($listNik)) continue;
                    foreach ($listNik as $r) {
                        if (!is_array($r)) continue;
                        $jb = $this->jenisToArray($r['jenis_bantuan'] ?? $r['jenis'] ?? []);
                        foreach ($jb as $j) {
                            $distinct[(string) $j] = true;
                        }
                    }
                }
            }
            $jenisAktif = count($distinct);
        }


        $jenisList = $this->masterJenisList();

        return view('petugas.dashboard', [
            'total'       => (int) $totalTahun,
            'jumlahJenis' => (int) $jenisAktif,

            'tahun'       => $tahun,
            'daftarJenis' => $jenisList,
            'filters'     => [
                'tahun' => $tahun,
                'jenis' => $jenisParam, 
            ],

            'labelsKecamatan' => $chartKec['labels'],
            'dataKecamatan'   => $chartKec['data'],
            'labelsGrowth'    => $chartTrenBulanan['labels'],
            'dataGrowth'      => $chartTrenBulanan['data'],

            'now' => $now,
        ]);
    }

    /* ================= master jenis ================= */

    protected function masterJenisList(): array
    {
        $names = [];
        foreach (['jenis', 'jenis_bantuan', 'master_jenis'] as $node) {
            try {
                $val = $this->db->getReference($node)->getValue();
                if (!is_array($val)) continue;
                foreach ($val as $item) {
                    if (is_array($item)) {
                        $n = trim((string) ($item['nama'] ?? $item['name'] ?? ''));
                        if ($n !== '') $names[$n] = true;
                    } else {
                        $n = trim((string) $item);
                        if ($n !== '') $names[$n] = true;
                    }
                }
            } catch (\Throwable $e) {}
        }
        $out = array_keys($names);
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    protected function countJenisAktifFromMaster(): ?int
    {
        $candidates = ['jenis', 'jenis_bantuan', 'master_jenis'];
        $found = false;
        $count = 0;

        foreach ($candidates as $node) {
            try {
                $val = $this->db->getReference($node)->getValue();
                if (!is_array($val)) continue;
                $found = true;
                foreach ($val as $item) {
                    if (!is_array($item)) {
                        $count++;
                        continue;
                    }
                    $status   = $item['status'] ?? null;
                    $isActive = null;

                    if ($status !== null) {
                        $s       = strtolower((string) $status);
                        $isActive = in_array($s, ['aktif','active','1','ya','true','ongoing','berjalan'], true);
                    } elseif (array_key_exists('is_active', $item)) {
                        $isActive = (bool) $item['is_active'];
                    } else {
                        $isActive = true;
                    }

                    if ($isActive) $count++;
                }
            } catch (\Throwable $e) {}
        }

        return $found ? $count : null;
    }
}
