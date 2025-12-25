<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Database;

class DashboardController extends Controller
{
    public function __construct(private Database $db) {}

    /* ================= Helpers umum ================= */

    private function readTahun(Request $request): int
    {
        $in = $request->query('tahun', date('Y'));
        return (int)(is_array($in) ? ($in[0] ?? date('Y')) : $in);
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
        return $t === '' ? 'Tidak Diketahui'
            : (function_exists('mb_convert_case') ? mb_convert_case($t, MB_CASE_TITLE, 'UTF-8') : ucwords($t));
    }

    private function extractKecamatan(array $r): string
    {
        $candidates = [
            'kecamatan',
            'kecamatan_nama',
            'kec',
            'alamat.kecamatan',
            'alamat_kecamatan',
            'wilayah.kecamatan',
            'domisili.kecamatan',
        ];
        foreach ($candidates as $path) {
            $v = data_get($r, $path);
            if (is_string($v) && trim($v) !== '') return trim($v);
        }
        return '';
    }

    private function jenisToArray($v): array
    {
        if (is_array($v)) {
            $out = [];
            $stack = [$v];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $x) {
                    if (is_array($x)) { $stack[] = $x; continue; }
                    if (!is_scalar($x)) continue;
                    $s = trim((string)$x);
                    if ($s !== '') $out[] = $s;
                }
            }
            $m = [];
            foreach ($out as $s) $m[strtolower($s)] = $s;
            return array_values($m);
        }
        $s = trim((string)$v);
        return $s !== '' ? [$s] : [];
    }

    private function normJenis(string $s): string
    {
        $k = strtolower(trim($s));
        return match ($k) {
            'rastra'  => 'Rastra',
            'pbi'     => 'PBI',
            'pkh'     => 'PKH',
            'atensi'  => 'Atensi',
            'sembako' => 'Sembako',
            'yapi'    => 'Yapi',
            default   => ucfirst($k),
        };
    }

    private function masterJenisList(): array
    {
        $prefer = [];
        foreach (['jenis', 'jenis_bantuan', 'master_jenis'] as $node) {
            try {
                $val = $this->db->getReference($node)->getValue();
                if (!is_array($val)) continue;
                foreach ($val as $item) {
                    $n = is_array($item) ? ($item['nama'] ?? $item['name'] ?? '') : (string)$item;
                    $n = $this->normJenis($n);
                    if ($n !== '') $prefer[$n] = true;
                }
            } catch (\Throwable $e) {}
        }

        $fallback = ['Atensi','PBI','PKH','Rastra','Sembako','Yapi'];
        if (!$prefer) return $fallback;

        $ordered = [];
        foreach ($fallback as $f) if (isset($prefer[$f])) $ordered[] = $f;
        foreach ($prefer as $k => $_) if (!in_array($k, $ordered, true)) $ordered[] = $k;
        return $ordered;
    }

    /* ============ Profil cache ============ */

    private array $profilCache = [];

    private function getProfil(string $nik): ?array
    {
        if (array_key_exists($nik, $this->profilCache)) return $this->profilCache[$nik];

        try {
            $p = $this->db->getReference('penerima/'.$nik)->getValue();
            $this->profilCache[$nik] = is_array($p) ? $p : null;
        } catch (\Throwable $e) {
            $this->profilCache[$nik] = null;
        }

        return $this->profilCache[$nik];
    }

    private function kecamatanFromProfil(string $nik): string
    {
        $p = $this->getProfil($nik) ?? [];
        $kec = '';
        if (is_array($p)) {
            $kec = $p['kecamatan']
                ?? ($p['alamat']['kecamatan'] ?? ($p['kecamatan_nama'] ?? ''));
            $kec = is_string($kec) ? trim($kec) : '';
        }
        return $this->prettyKecLabel($kec);
    }

    private function jenisFromPayloadOrProfil(string $nik, array $payload): array
    {
        $jenis = $this->jenisToArray($payload['jenis_bantuan'] ?? $payload['jenis'] ?? []);
        if (!$jenis) {
            $p = $this->getProfil($nik);
            if (is_array($p)) {
                $jenis = $this->jenisToArray($p['jenis_bantuan'] ?? $p['jenis'] ?? []);
            }
        }
        return array_map([$this,'normJenis'], $jenis);
    }

    /* ============ Normalisasi NIK & pilih row terbaik ============ */

    private function isNikKey(mixed $k): bool
    {
        if (!is_string($k)) return false;
        $k = trim($k);
        return (bool) preg_match('/^\d{8,32}$/', $k);
    }

    private function normNikFromField(mixed $v): string
    {
        $s = preg_replace('/\D+/', '', (string)$v);
        return (preg_match('/^\d{8,32}$/', $s)) ? $s : '';
    }

    private function looksLikeRow(array $r): bool
    {
        $hasIdent = isset($r['nik']) || isset($r['nama']);
        $hasDimen = isset($r['kecamatan']) || isset($r['kelurahan']) || isset($r['jenis_bantuan']) || isset($r['jenis']);
        $hasTime  = isset($r['tanggal']) || isset($r['updated_at']) || isset($r['created_at']) || isset($r['tahun']) || isset($r['bulan']);
        return ($hasIdent || $hasDimen || $hasTime);
    }

    private function rowTs(array $r): int
    {
        $cand = $r['updated_at'] ?? $r['tanggal'] ?? $r['created_at'] ?? null;
        $ts = $cand ? strtotime((string)$cand) : 0;
        return is_int($ts) ? $ts : 0;
    }

    private function pickBestRow(array $node): array
    {
        if ($this->looksLikeRow($node)) return $node;

        $best = [];
        $bestTs = -1;

        foreach ($node as $child) {
            if (!is_array($child)) continue;
            $ts = $this->rowTs($child);
            if ($ts >= $bestTs) {
                $bestTs = $ts;
                $best = $child;
            }
        }

        return $best;
    }

    private function collectNikRows(mixed $monthNode): array
    {
        $out = []; // nik => ['row'=>array, 'ts'=>int]
        $stack = [$monthNode];

        $put = function (string $nik, array $row) use (&$out) {
            $nik = $this->normNikFromField($nik);
            if ($nik === '') return;

            $rowTs = $this->rowTs($row);
            if (!isset($out[$nik]) || $rowTs >= ($out[$nik]['ts'] ?? -1)) {
                $out[$nik] = ['row' => $row, 'ts' => $rowTs];
            }
        };

        while ($stack) {
            $cur = array_pop($stack);
            if (!is_array($cur)) continue;

            foreach ($cur as $k => $v) {
                if ($this->isNikKey($k)) {
                    if (is_array($v)) {
                        $row = $this->pickBestRow($v);
                        $put((string)$k, $row ?: $v);
                        $stack[] = $v;
                    }
                    continue;
                }

                if (is_array($v)) {
                    $fieldNik = $this->normNikFromField($v['nik'] ?? '');
                    if ($fieldNik !== '') {
                        $row = $this->looksLikeRow($v) ? $v : $this->pickBestRow($v);
                        $put($fieldNik, $row ?: $v);
                    }
                    $stack[] = $v;
                }
            }
        }

        // flatten
        $final = [];
        foreach ($out as $nik => $pack) {
            $final[$nik] = is_array($pack['row']) ? $pack['row'] : [];
        }
        return $final;
    }

    /* ======== Hitung jumlah jenis bantuan aktif (dari master admin) ======== */

    private function jenisBantuanAktifFromAdmin(): int
    {
        $nodes = [
            'jenis_bantuan',
            'master/jenis_bantuan',
            'admin/jenis_bantuan',
            'master_jenis',
        ];

        foreach ($nodes as $node) {
            try {
                $val = $this->db->getReference($node)->getValue();
                if (!is_array($val)) continue;

                $count = 0;
                foreach ($val as $k => $row) {
                    if (is_array($row)) {
                        if (!empty($row['deleted_at'])) continue;
                        if (array_key_exists('is_deleted', $row)) {
                            $flag = $row['is_deleted'];
                            $truthy = is_bool($flag)
                                ? $flag
                                : in_array(strtolower((string)$flag), ['1','true','yes'], true);
                            if ($truthy) continue;
                        }
                        $name = trim((string)($row['nama'] ?? $row['name'] ?? ''));
                        if ($name === '') $name = (string)$k;
                        if ($name !== '') $count++;
                        continue;
                    }

                    $name = trim((string)$row);
                    if ($name !== '') $count++;
                }

                return $count;
            } catch (\Throwable $e) {}
        }

        return 0;
    }

    /* ============================ Action ============================ */

    public function index(Request $request)
    {
        $tahun       = $this->readTahun($request);
        $masterJenis = $this->masterJenisList();
        $trend = array_fill(1, 12, 0);
        $totalTahun = 0;
        $perKecMap = []; 
        $setJenisNik = []; 

        try {
            $ppYear = $this->db->getReference("penerima_periode/{$tahun}")->getValue() ?? [];
        } catch (\Throwable $e) {
            $ppYear = [];
        }

        if (is_array($ppYear) && !empty($ppYear)) {
            foreach ($ppYear as $blKey => $monthNode) {
                $bl = (int)$blKey;
                if ($bl < 1 || $bl > 12) continue;
                if (!is_array($monthNode)) continue;

                $nikRows = $this->collectNikRows($monthNode);

                $trend[$bl] = count($nikRows);
                $totalTahun += $trend[$bl];

                foreach ($nikRows as $nik => $row) {
                    $kecRaw = $this->extractKecamatan($row);
                    $kecLabel = $kecRaw !== '' ? $this->prettyKecLabel($kecRaw) : $this->kecamatanFromProfil($nik);

                    $key = $this->canonKecKey($kecLabel);
                    if ($key === '') $key = 'tidak-diketahui';

                    if (!isset($perKecMap[$key])) {
                        $perKecMap[$key] = ['label' => $kecLabel, 'count' => 1];
                    } else {
                        $perKecMap[$key]['count']++;
                        if (mb_strlen($kecLabel) > mb_strlen($perKecMap[$key]['label'])) {
                            $perKecMap[$key]['label'] = $kecLabel;
                        }
                    }

                    foreach ($this->jenisFromPayloadOrProfil($nik, is_array($row) ? $row : []) as $j) {
                        $setJenisNik[$j] ??= [];
                        $setJenisNik[$j][$nik] = true;
                    }
                }
            }
        } else {
            try {
                $all = $this->db->getReference('penerima')->getValue() ?? [];
            } catch (\Throwable $e) { $all = []; }

            if (is_array($all)) {
                foreach ($all as $nikKey => $r) {
                    if (!is_array($r)) continue;
                    $nik = $this->normNikFromField($nikKey);
                    if ($nik === '') continue;

                    $tgl = $r['tanggal'] ?? null;
                    $th  = (int)($r['tahun'] ?? ($tgl ? (int)date('Y', strtotime((string)$tgl)) : 0));
                    if ($th !== $tahun) continue;

                    $bl  = (int)($r['bulan'] ?? ($tgl ? (int)date('n', strtotime((string)$tgl)) : 0));
                    if ($bl < 1 || $bl > 12) continue;

                    $trend[$bl]++;
                    $totalTahun++;

                    $kecRaw   = $this->extractKecamatan($r);
                    $kecLabel = $kecRaw !== '' ? $this->prettyKecLabel($kecRaw) : $this->kecamatanFromProfil($nik);
                    $key = $this->canonKecKey($kecLabel);
                    if ($key === '') $key = 'tidak-diketahui';

                    $perKecMap[$key] ??= ['label' => $kecLabel, 'count' => 0];
                    $perKecMap[$key]['count']++;

                    foreach ($this->jenisToArray($r['jenis_bantuan'] ?? $r['jenis'] ?? []) as $j) {
                        $name = $this->normJenis($j);
                        $setJenisNik[$name] ??= [];
                        $setJenisNik[$name][$nik] = true;
                    }
                }
            }
        }

        uasort($perKecMap, fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
        $labelsKecamatan = array_values(array_column($perKecMap, 'label'));
        $dataKecamatan   = array_values(array_map('intval', array_column($perKecMap, 'count')));
        $dataBulan = [];
        for ($m=1; $m<=12; $m++) {
            $dataBulan[] = (int)($trend[$m] ?? 0);
        }

        // distribusi jenis (unik per NIK)
        $jenisCountMap = [];
        foreach ($setJenisNik as $j => $set) {
            $jenisCountMap[$j] = count($set);
        }

        $labelsJenis = [];
        $dataJenis   = [];
        foreach ($masterJenis as $j) {
            if (!array_key_exists($j, $jenisCountMap)) continue;
            $labelsJenis[] = $j;
            $dataJenis[]   = (int)$jenisCountMap[$j];
        }
        if (!$labelsJenis && $jenisCountMap) {
            foreach ($jenisCountMap as $j => $c) {
                $labelsJenis[] = $j;
                $dataJenis[]   = (int)$c;
            }
        }

        $jenisAktif = $this->jenisBantuanAktifFromAdmin();

        return view('atasan.dashboard.index', [
            'tahun'           => $tahun,
            'totalTahun'      => (int)$totalTahun,

            'labelsKecamatan' => $labelsKecamatan,
            'dataKecamatan'   => $dataKecamatan,

            'dataBulan'       => $dataBulan,

            'labelsJenis'     => $labelsJenis,
            'dataJenis'       => $dataJenis,

            'jenisAktif'      => (int)$jenisAktif,
        ]);
    }
}
