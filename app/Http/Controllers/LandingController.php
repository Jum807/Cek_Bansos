<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Kreait\Firebase\Factory;
use Carbon\Carbon;

class LandingController extends Controller
{
    /** @var \Kreait\Firebase\Database|null */
    protected $db = null;

    public function __construct()
    {
        try {
            $cred = env('FIREBASE_CREDENTIALS');
            $url  = env('FIREBASE_DATABASE_URL');

            if (!empty($cred) && !empty($url)) {
                $this->db = (new Factory)
                    ->withServiceAccount(base_path($cred))
                    ->withDatabaseUri($url)
                    ->createDatabase();
            }
        } catch (\Throwable $e) {
            $this->db = null;
        }
    }

    public function index(Request $request)
    {
        $rawNik = $request->query('nik', '');
        $nik    = preg_replace('/\D+/', '', (string)$rawNik);

        $error   = session('error');
        $profil  = null;
        $bantuan = null;
        $riwayat = [];

        if ($nik !== '') {
            if (strlen($nik) !== 16) {
                $error = 'Masukkan NIK 16 digit yang valid.';
            } else {
                $profil = [
                    'nik'       => $nik,
                    'nama'      => '-',
                    'kelurahan' => '-',
                    'kecamatan' => '-',
                ];

                if ($this->db) {
                    $this->scanRootForNik('penerima', $nik, $riwayat, $profil);
                    $this->scanRootForNik('petugas',  $nik, $riwayat, $profil, 'penerima');
                }

                if (!empty($riwayat)) {
                    usort($riwayat, function (array $a, array $b): int {
                        $ta = $this->toSortableDate($a['tanggal'] ?? null);
                        $tb = $this->toSortableDate($b['tanggal'] ?? null);
                        return strcmp($tb, $ta);
                    });
                }

                $bantuan = $this->buildBantuanAggregate($riwayat ?? []);
            }
        }
        $hasAnyBantuan = false;
        if (is_array($bantuan)) {
            foreach ($bantuan as $v) {
                if (!empty($v['status'])) { $hasAnyBantuan = true; break; }
            }
        }
        $hasAnyData    = !empty($riwayat) || $hasAnyBantuan;
        $notRegistered = ($nik !== '') && (!$hasAnyData || $error);
        $displayName   = ($profil['nama'] ?? null) && $profil['nama'] !== '-' ? $profil['nama'] : 'Anda';

        return view('landing.index', [
            'nik'            => $nik,
            'profil'         => $profil,
            'bantuan'        => $bantuan,
            'error'          => $error,
            'notRegistered'  => $notRegistered,
            'displayName'    => $displayName,
        ]);
    }

    public function aliasCekNik(Request $request)
    {
        $raw = $request->input('nik', $request->query('nik', ''));
        $nik = preg_replace('/\D+/', '', (string)$raw);

        if ($nik === '' || strlen($nik) !== 16) {
            return redirect()->route('landing')->with('error', 'Masukkan NIK 16 digit yang valid.');
        }
        return redirect()->route('landing', ['nik' => $nik]);
    }

    /* ================== Pemindaian Firebase ================== */
    private function scanRootForNik(string $rootKey, string $nik, array &$riwayat, array &$profil, ?string $mustContainKey = null): void
    {
        try {
            $root = $this->db->getReference($rootKey)->getValue() ?? [];
        } catch (\Throwable $e) {
            $root = [];
        }
        if (!is_array($root)) return;

        if ($mustContainKey) {
            foreach ($root as $sub) {
                if (is_array($sub) && isset($sub[$mustContainKey]) && is_array($sub[$mustContainKey])) {
                    $this->scanArrayForNik($sub[$mustContainKey], $nik, $riwayat, $profil);
                }
            }
        } else {
            $this->scanArrayForNik($root, $nik, $riwayat, $profil);
        }
    }

    private function scanArrayForNik(array $node, string $nik, array &$riwayat, array &$profil): void
    {
        $stack = [$node];

        while ($stack) {
            $cur = array_pop($stack);
            if (!is_array($cur)) continue;

            foreach ($cur as $k => $v) {
                if (is_array($v)) {
                    // NIK sebagai key
                    $keyDigits = preg_replace('/\D+/', '', (string)$k);
                    if ($keyDigits === $nik) {
                        if (!isset($v['nik'])) $v['nik'] = $keyDigits;
                        $this->pushRecord($v, $riwayat, $profil);
                    }

                    $hasRecordShape = false;
                    foreach (['nik','nama','nama_lengkap','jenis','jenis_bantuan','detail','identitas'] as $rk) {
                        if (array_key_exists($rk, $v)) { $hasRecordShape = true; break; }
                    }
                    if ($hasRecordShape) {
                        $curNik = preg_replace('/\D+/', '', (string)($this->firstVal($v, [
                            'nik','detail.nik','identitas.nik',
                        ]) ?? ''));
                        if ($curNik === $nik) {
                            $this->pushRecord($v, $riwayat, $profil);
                        }
                    }
                    $stack[] = $v;
                }
            }
        }
    }

    private function pushRecord(array $src, array &$riwayat, array &$profil): void
    {
        $tanggal = $this->firstVal($src, [
            'tanggal','tgl','created_at','date','waktu','detail.tanggal','detail.tgl'
        ]);

        $nama = $this->firstNonEmpty($src, [
            'nama','nama_lengkap','identitas.nama','detail.nama','profile.nama',
        ]);

        $kelurahan = $this->firstNonEmpty($src, [
            'kelurahan','alamat.kelurahan','alamat.desa','kel','desa','detail.kelurahan','alamat'
        ]);

        $kecamatan = $this->firstNonEmpty($src, [
            'kecamatan','alamat.kecamatan','kec','detail.kecamatan',
        ]);

        $jenis   = $this->firstVal($src, ['jenis','jenis_bantuan','detail.jenis']);

        $row = [
            'nik'       => (string)($this->firstVal($src, ['nik','detail.nik','identitas.nik']) ?? $profil['nik']),
            'nama'      => $this->isFilled($nama) ? (string)$nama : '-',
            'kelurahan' => $this->isFilled($kelurahan) ? (string)$kelurahan : '-',
            'kecamatan' => $this->isFilled($kecamatan) ? (string)$kecamatan : '-',
            'tanggal'   => $this->fmtDateHuman($tanggal),
            'bulan'     => $this->extractMonth($src, $tanggal),
            'tahun'     => $this->extractYear($src, $tanggal),
            'jenis'     => $this->jenisToArray($jenis),
        ];

        if ($this->isFilled($row['nama'])      && !$this->isFilled($profil['nama']))      $profil['nama'] = $row['nama'];
        if ($this->isFilled($row['kelurahan']) && !$this->isFilled($profil['kelurahan'])) $profil['kelurahan'] = $row['kelurahan'];
        if ($this->isFilled($row['kecamatan']) && !$this->isFilled($profil['kecamatan'])) $profil['kecamatan'] = $row['kecamatan'];

        $riwayat[] = $row;
    }

    private function buildBantuanAggregate(array $riwayat): array
    {
        $labels = ['Rastra','PBI','PKH','Atensi','Sembako','Yapi'];
        $agg = [];
        foreach ($labels as $L) $agg[$L] = ['status' => false, 'periode' => null];

        foreach ($riwayat as $r) {
            $jenisList = $r['jenis'] ?? [];
            $bulan = (int)($r['bulan'] ?? 0);
            $tahun = (int)($r['tahun'] ?? 0);

            foreach ($jenisList as $j) {
                $name = $this->normalizeJenis($j);
                if (!isset($agg[$name])) $agg[$name] = ['status' => false, 'periode' => null];

                $agg[$name]['status'] = true;

                if ($bulan && $tahun) {
                    $cur = $agg[$name]['_m'] ?? null;
                    $stamp = $tahun * 100 + $bulan;
                    if (!$cur || $stamp > $cur) {
                        $agg[$name]['_m'] = $stamp;
                        $agg[$name]['periode'] = strtoupper(Carbon::create()->month($bulan)->isoFormat('MMM')) . ' ' . $tahun;
                    }
                }
            }
        }

        foreach ($agg as &$v) unset($v['_m']);
        return $agg;
    }

    /* ================== Utils ================== */
    private function firstVal(array $arr, array $paths): mixed
    {
        foreach ($paths as $p) {
            $v = $this->dotGet($arr, $p);
            if ($v !== null) return $v;
        }
        return null;
    }

    private function firstNonEmpty(array $arr, array $paths): mixed
    {
        foreach ($paths as $p) {
            $v = $this->dotGet($arr, $p);
            if ($v === null) continue;
            $s = trim(is_scalar($v) ? (string)$v : '');
            if ($s !== '') return $s;
        }
        return null;
    }

    private function dotGet(array $arr, string $path): mixed
    {
        $keys = explode('.', $path);
        $cur = $arr;
        foreach ($keys as $k) {
            if (!is_array($cur) || !array_key_exists($k, $cur)) return null;
            $cur = $cur[$k];
        }
        return $cur;
    }

    private function isFilled(mixed $val): bool
    {
        return is_string($val) ? trim($val) !== '' && $val !== '-' : !empty($val);
    }

    private function fmtDateHuman(null|array|string $src): string
    {
        if (is_array($src)) {
            $d = $src['day'] ?? ($src['d'] ?? null);
            $m = $src['month'] ?? ($src['m'] ?? null);
            $y = $src['year'] ?? ($src['y'] ?? null);
            return ($d && $m && $y) ? sprintf('%02d/%02d/%04d', (int)$d, (int)$m, (int)$y) : '-';
        }
        try {
            return $src ? Carbon::parse((string)$src)->format('d/m/Y') : '-';
        } catch (\Throwable $e) { return '-'; }
    }

    private function toSortableDate(null|array|string $src): string
    {
        if (is_array($src)) {
            $d = $src['day'] ?? ($src['d'] ?? null);
            $m = $src['month'] ?? ($src['m'] ?? null);
            $y = $src['year'] ?? ($src['y'] ?? null);
            return ($d && $m && $y) ? sprintf('%04d-%02d-%02d', (int)$y, (int)$m, (int)$d) : '';
        }
        try { return $src ? Carbon::parse((string)$src)->format('Y-m-d') : ''; }
        catch (\Throwable $e) { return ''; }
    }

    private function extractMonth(array $row, null|array|string $tanggal): int
    {
        $candidates = [$row['bulan'] ?? null, $row['month'] ?? null, $this->dotGet($row, 'periode.bulan'), $this->dotGet($row, 'periode.month')];
        foreach ($candidates as $m) { if ($m) return (int)$m; }
        try { return $tanggal ? (int)Carbon::parse((string)$tanggal)->format('n') : 0; }
        catch (\Throwable $e) { return 0; }
    }

    private function extractYear(array $row, null|array|string $tanggal): int
    {
        $candidates = [$row['tahun'] ?? null, $row['year'] ?? null, $this->dotGet($row, 'periode.tahun'), $this->dotGet($row, 'periode.year')];
        foreach ($candidates as $y) { if ($y) return (int)$y; }
        try { return $tanggal ? (int)Carbon::parse((string)$tanggal)->format('Y') : 0; }
        catch (\Throwable $e) { return 0; }
    }

    private function jenisToArray(null|array|string $jenis): array
    {
        if (is_array($jenis)) {
            $out = []; $stack = [$jenis];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $v) {
                    if (is_array($v)) { $stack[] = $v; continue; }
                    $s = trim((string)$v);
                    if ($s !== '') $out[] = $s;
                }
            }
            return $out;
        }
        $s = trim((string)$jenis);
        return $s !== '' ? [$s] : [];
    }

    private function normalizeJenis(string $s): string
    {
        $k = strtolower(trim($s));
        $map = [
            'rastra'   => 'Rastra',
            'pbi'      => 'PBI',
            'pkh'      => 'PKH',
            'atensi'   => 'Atensi',
            'sembako'  => 'Sembako',
            'yapi'     => 'Yapi',
        ];
        return $map[$k] ?? ucfirst($k);
    }
}
