<?php

namespace App\Services;

use Carbon\Carbon;
use Kreait\Firebase\Factory;

class PenerimaService
{
    protected ?\Kreait\Firebase\Database $db = null;

    /** Cache per request */
    protected array $cacheProfil = [];
    protected array $cacheYearNode = [];          // [tahun => array]
    protected array $cacheJenisTahun = [];        // ["nik|tahun" => array]
    protected ?array $cachePeriodeRoot = null;    // penerima_periode root
    protected ?array $cacheMasterMap = null;      // map nik => profilRaw (gabungan 3 root)

    public function __construct()
    {
        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');
        $envJson = env('FIREBASE_CREDENTIALS_JSON');

        $isAbsolute = function (string $p): bool {
            return str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p) === 1;
        };

        try {
            if (!empty($envJson)) {
                $decoded = json_decode($envJson, true);
                if (!is_array($decoded)) {
                    throw new \RuntimeException('FIREBASE_CREDENTIALS_JSON tidak valid.');
                }
                $factory = $factory->withServiceAccount($decoded);
            } elseif (!empty($envPath)) {
                $credPath = $isAbsolute($envPath) ? $envPath : base_path($envPath);
                if (!is_file($credPath)) {
                    throw new \RuntimeException("File kredensial tidak ditemukan: {$credPath}");
                }
                $factory = $factory->withServiceAccount($credPath);
            } elseif (is_file(storage_path('app/firebase/service-account.json'))) {
                $factory = $factory->withServiceAccount(storage_path('app/firebase/service-account.json'));
            } else {
                throw new \RuntimeException('Firebase credentials tidak ditemukan.');
            }

            if ($url = env('FIREBASE_DATABASE_URL')) {
                $factory = $factory->withDatabaseUri($url);
            }

            $this->db = $factory->createDatabase();
        } catch (\Throwable $e) {
            $this->db = null;
        }
    }

    /* =====================================================================
     | PUBLIC API
     |===================================================================== */

    public function listFromPetugas(array $filter = []): array
    {
        if (!$this->db) return [];

        $tahun = (int)($filter['tahun'] ?? 0);
        $bulan = (int)($filter['bulan'] ?? 0);
        $nikQ  = preg_replace('/\D+/', '', (string)($filter['nik'] ?? ''));

        $rowsIdx = $tahun > 0
            ? $this->collectFromPeriodIndex($tahun, $bulan, $nikQ)
            : $this->collectAllYearsFromPeriodIndex($bulan, $nikQ);

        $rowsRoot = $this->collectFromPenerimaRoot($tahun, $bulan, $nikQ);

        // union (nik|tahun|bulan)
        $seen = [];
        $out  = [];

        foreach (array_merge($rowsIdx, $rowsRoot) as $r) {
            $nikRow = preg_replace('/\D+/', '', (string)($r['nik'] ?? ''));
            if ($nikRow === '') continue;

            $th = (int)($r['tahun'] ?? 0);
            $bl = (int)($r['bulan'] ?? 0);

            $k = $nikRow . '|' . $th . '|' . $bl;
            if (isset($seen[$k])) continue;
            $seen[$k] = true;

            // pastikan tanggal tidak kosong
            $tgl = $r['tanggal'] ?? ($r['tanggal_fmt'] ?? null);
            $tgl = is_scalar($tgl) ? trim((string)$tgl) : '';
            if ($tgl === '' || $tgl === '-') {
                if ($th > 0 && $bl >= 1 && $bl <= 12) $tgl = sprintf('01/%02d/%04d', $bl, $th);
                else $tgl = '-';
            }
            $r['tanggal'] = $tgl;

            $out[] = $r;
        }

        /**
         * FIX utama untuk kasus kamu (Semua Tahun/Bulan, nik kosong):
         * - Tambahkan penerima yang ada di master root tetapi tidak muncul di union periode/root scan.
         */
        if ($tahun === 0 && $bulan === 0 && $nikQ === '') {
            $this->appendMissingFromMaster($out);
        }

        usort($out, function ($a, $b) {
            if (($a['tahun'] ?? 0) !== ($b['tahun'] ?? 0)) {
                return ($b['tahun'] ?? 0) <=> ($a['tahun'] ?? 0);
            }
            if (($a['bulan'] ?? 0) !== ($b['bulan'] ?? 0)) {
                return ($b['bulan'] ?? 0) <=> ($a['bulan'] ?? 0);
            }
            return strcasecmp((string)($a['nama'] ?? ''), (string)($b['nama'] ?? ''));
        });

        return $out;
    }

    public function findByNikFromPetugas(string $nik): ?array
    {
        if (!$this->db) return null;

        $nik = preg_replace('/\D+/', '', (string)$nik);
        if ($nik === '') return null;

        $profil = $this->getProfil($nik);
        if (!$profil) return null;

        $rekap = $this->rekapJenisPeriode($nik);

        $tanggal = $profil['tanggal_fmt'] ?? '-';
        if ($tanggal === '-' || $tanggal === '') {
            $tanggal = $this->latestTanggalFromPeriodIndex($nik) ?: '-';
        }

        return [
            'nik'        => $nik,
            'nama'       => $profil['nama']       ?? '-',
            'kecamatan'  => $profil['kecamatan']  ?? '-',
            'kelurahan'  => $profil['kelurahan']  ?? '-',
            'alamat'     => $profil['alamat']     ?? '-',
            'rtrw'       => $profil['rtrw']       ?? '-',
            'tanggal'    => $tanggal,
            'rekapJenis' => $rekap,
        ];
    }

    public function deletePenerimaDanRiwayat(string $nik): bool
    {
        if (!$this->db) return false;

        $nik = preg_replace('/\D+/', '', (string)$nik);
        if ($nik === '') return false;

        $ok = true;

        foreach (['penerima', 'Penerima', 'PENERIMA'] as $root) {
            try {
                $this->db->getReference($root.'/'.$nik)->remove();
            } catch (\Throwable $e) {
                $ok = false;
            }
        }

        $root = $this->getPeriodeRoot();
        if (is_array($root)) {
            foreach ($root as $tahunKey => $byMonth) {
                $tahun = (int)$tahunKey;
                if ($tahun <= 0 || !is_array($byMonth)) continue;

                foreach ($byMonth as $bulanKey => $_) {
                    $bulan = (int)$bulanKey;
                    if ($bulan < 1 || $bulan > 12) continue;

                    try {
                        $this->db->getReference("penerima_periode/{$tahun}/{$bulan}/{$nik}")->remove();
                    } catch (\Throwable $e) {
                        $ok = false;
                    }
                }
            }
        }

        return $ok;
    }

    /**
     * FIX PERF: cache + scan hanya /penerima_periode/{tahun} jika tahunFilter terisi.
     */
    public function jenisAktifPadaTahun(string $nik, ?int $tahunFilter = null): array
    {
        if (!$this->db) return [];

        $nik = preg_replace('/\D+/', '', (string)$nik);
        if ($nik === '') return [];

        if ($tahunFilter === null) {
            $rekap = $this->rekapJenisPeriode($nik);
            $out = [];
            foreach ($rekap as $jenis => $info) {
                if (!empty($info['periode'])) $out[] = $jenis;
            }
            $out = array_values(array_unique($out));
            sort($out, SORT_NATURAL | SORT_FLAG_CASE);
            return $out;
        }

        $tahunFilter = (int)$tahunFilter;
        if ($tahunFilter <= 0) return [];

        $cacheKey = $nik.'|'.$tahunFilter;
        if (array_key_exists($cacheKey, $this->cacheJenisTahun)) {
            return $this->cacheJenisTahun[$cacheKey];
        }

        $yearNode = $this->getYearNode($tahunFilter);
        if (!is_array($yearNode) || empty($yearNode)) {
            $this->cacheJenisTahun[$cacheKey] = [];
            return [];
        }

        $profil = $this->getProfil($nik);
        $fallbackJenis = $profil ? $this->jenisToArray($profil['jenis_bantuan'] ?? []) : [];

        $jenisSet = [];

        foreach ($yearNode as $bulanKey => $listNikRaw) {
            $bulan = (int)$bulanKey;
            if ($bulan < 1 || $bulan > 12) continue;
            if (!is_array($listNikRaw)) continue;

            $node = $listNikRaw[$nik] ?? null;
            if ($node === null) {
                foreach ($listNikRaw as $k => $v) {
                    $d = preg_replace('/\D+/', '', (string)$k);
                    if ($d === $nik) { $node = $v; break; }
                }
            }
            if ($node === null) continue;

            $payload = $this->pickLatestPayload($node);
            $jenis   = $this->jenisToArray(is_array($payload) ? ($payload['jenis_bantuan'] ?? []) : []);

            if (empty($jenis)) $jenis = $fallbackJenis;

            foreach ($jenis as $j) {
                $jenisSet[$this->normalizeJenis((string)$j)] = true;
            }
        }

        $out = array_keys($jenisSet);
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);

        return $this->cacheJenisTahun[$cacheKey] = $out;
    }

    /* =====================================================================
     | COLLECTORS
     |===================================================================== */

    protected function collectFromPeriodIndex(int $tahun, int $bulan, string $nikQ): array
    {
        $out    = [];
        $seen   = [];
        $months = ($bulan >= 1 && $bulan <= 12) ? [$bulan] : range(1, 12);

        foreach ($months as $m) {
            try {
                $node = sprintf('penerima_periode/%d/%d', $tahun, $m);
                $raw  = $this->db->getReference($node)->getValue() ?? [];
            } catch (\Throwable $e) {
                $raw = [];
            }

            if (!is_array($raw) || empty($raw)) continue;

            $nikMap = $this->extractLatestNikMapFromMonthNode($raw);

            foreach ($nikMap as $nik => $payload) {
                if ($nikQ !== '' && strpos($nik, $nikQ) === false) continue;

                $key = $nik.'|'.$tahun.'|'.$m;
                if (isset($seen[$key])) continue;
                $seen[$key] = true;

                // FIX: jangan skip kalau profil tidak ada (ini sering jadi penyebab 23 vs 24)
                $profil = $this->getProfil($nik);

                $tanggalSrc = is_array($payload) ? ($payload['tanggal'] ?? ($payload['updated_at'] ?? null)) : null;
                [$tglFmt]   = $this->parseTanggalLoose($tanggalSrc);

                if ((!$tglFmt || $tglFmt === '-') && $profil && !empty($profil['tanggal_fmt']) && $profil['tanggal_fmt'] !== '-') {
                    $tglFmt = $profil['tanggal_fmt'];
                }
                if (!$tglFmt || $tglFmt === '-') {
                    $tglFmt = sprintf('01/%02d/%04d', $m, $tahun);
                }

                $jenisArr = $this->jenisToArray(is_array($payload) ? ($payload['jenis_bantuan'] ?? []) : []);
                if (empty($jenisArr) && $profil && isset($profil['jenis_bantuan'])) {
                    $jenisArr = $this->jenisToArray($profil['jenis_bantuan']);
                }

                // fallback field kalau profil null
                $nama = $profil['nama'] ?? ($this->firstNonEmpty((array)$payload, ['nama','nama_lengkap','detail.nama','identitas.nama']) ?? '-');
                $kec  = $profil['kecamatan'] ?? ($this->firstNonEmpty((array)$payload, ['kecamatan','alamat.kecamatan','kec']) ?? '-');
                $kel  = $profil['kelurahan'] ?? ($this->firstNonEmpty((array)$payload, ['kelurahan','alamat.kelurahan','desa']) ?? '-');

                $out[] = [
                    'nik'           => $nik,
                    'nama'          => $nama ?: '-',
                    'kecamatan'     => $kec  ?: '-',
                    'kelurahan'     => $kel  ?: '-',
                    'tanggal'       => (string)$tglFmt,
                    'tahun'         => $tahun,
                    'bulan'         => $m,
                    'jenis_bantuan' => $jenisArr,
                ];
            }
        }

        return $out;
    }

    protected function collectAllYearsFromPeriodIndex(int $bulan, string $nikQ): array
    {
        $root = $this->getPeriodeRoot();
        if (!is_array($root) || empty($root)) return [];

        $out = [];
        foreach ($root as $tahunKey => $byMonth) {
            $tahun = (int)$tahunKey;
            if ($tahun <= 0 || !is_array($byMonth)) continue;

            $months = ($bulan >= 1 && $bulan <= 12) ? [$bulan] : range(1, 12);

            foreach ($months as $m) {
                if (!isset($byMonth[$m]) || !is_array($byMonth[$m])) continue;

                $nikMap = $this->extractLatestNikMapFromMonthNode($byMonth[$m]);

                foreach ($nikMap as $nik => $payload) {
                    if ($nikQ !== '' && strpos($nik, $nikQ) === false) continue;

                    $profil = $this->getProfil($nik);

                    $tanggalSrc = is_array($payload) ? ($payload['tanggal'] ?? ($payload['updated_at'] ?? null)) : null;
                    [$tglFmt]   = $this->parseTanggalLoose($tanggalSrc);

                    if ((!$tglFmt || $tglFmt === '-') && $profil && !empty($profil['tanggal_fmt']) && $profil['tanggal_fmt'] !== '-') {
                        $tglFmt = $profil['tanggal_fmt'];
                    }
                    if (!$tglFmt || $tglFmt === '-') {
                        $tglFmt = sprintf('01/%02d/%04d', $m, $tahun);
                    }

                    $jenisArr = $this->jenisToArray(is_array($payload) ? ($payload['jenis_bantuan'] ?? []) : []);
                    if (empty($jenisArr) && $profil && isset($profil['jenis_bantuan'])) {
                        $jenisArr = $this->jenisToArray($profil['jenis_bantuan']);
                    }

                    $nama = $profil['nama'] ?? ($this->firstNonEmpty((array)$payload, ['nama','nama_lengkap','detail.nama','identitas.nama']) ?? '-');
                    $kec  = $profil['kecamatan'] ?? ($this->firstNonEmpty((array)$payload, ['kecamatan','alamat.kecamatan','kec']) ?? '-');
                    $kel  = $profil['kelurahan'] ?? ($this->firstNonEmpty((array)$payload, ['kelurahan','alamat.kelurahan','desa']) ?? '-');

                    $out[] = [
                        'nik'           => $nik,
                        'nama'          => $nama ?: '-',
                        'kecamatan'     => $kec  ?: '-',
                        'kelurahan'     => $kel  ?: '-',
                        'tanggal'       => (string)$tglFmt,
                        'tahun'         => $tahun,
                        'bulan'         => $m,
                        'jenis_bantuan' => $jenisArr,
                    ];
                }
            }
        }

        return $out;
    }

    protected function collectFromPenerimaRoot(int $tahun, int $bulan, string $nikQ): array
    {
        $rows = $this->scanPenerimaRoots();
        $seen = [];
        $out  = [];

        foreach ($rows as $r) {
            $n = $this->normalizeRow($r);
            if ($n['nik'] === '') continue;

            if ($tahun && (int)$n['tahun'] !== $tahun) continue;
            if ($bulan && (int)$n['bulan'] !== $bulan) continue;
            if ($nikQ !== '' && strpos($n['nik'], $nikQ) === false) continue;

            $key = $n['nik'].'|'.$n['tahun'].'|'.$n['bulan'];
            if (isset($seen[$key])) continue;
            $seen[$key] = true;

            $tgl = $n['tanggal_fmt'];
            if (!$tgl || $tgl === '-') {
                if ((int)$n['tahun'] > 0 && (int)$n['bulan'] > 0) {
                    $tgl = sprintf('01/%02d/%04d', (int)$n['bulan'], (int)$n['tahun']);
                } else {
                    $tgl = '-';
                }
            }

            $out[] = [
                'nik'           => $n['nik'],
                'nama'          => $n['nama']      ?: '-',
                'kecamatan'     => $n['kecamatan'] ?: '-',
                'kelurahan'     => $n['kelurahan'] ?: '-',
                'tanggal'       => (string)$tgl,
                'tahun'         => $n['tahun'],
                'bulan'         => $n['bulan'],
                'jenis_bantuan' => $n['jenis_arr'],
                '_raw'          => $r,
            ];
        }

        return $out;
    }

    /* =====================================================================
     | FIX: append penerima yang cuma ada di master root
     |===================================================================== */

    protected function appendMissingFromMaster(array &$out): void
    {
        $present = [];
        foreach ($out as $r) {
            $nik = preg_replace('/\D+/', '', (string)($r['nik'] ?? ''));
            if ($nik !== '') $present[$nik] = true;
        }

        $master = $this->getMasterMap(); // gabungan penerima/Penerima/PENERIMA + bisa ambil NIK dari field
        if (!$master) return;

        foreach ($master as $nik => $profilRaw) {
            if (isset($present[$nik])) continue;
            if (!is_array($profilRaw)) $profilRaw = [];

            $profil = $this->profilFromRaw($profilRaw);

            $tgl = $profil['tanggal_fmt'] ?? '-';
            if ($tgl === '-' || $tgl === '') $tgl = '-';

            $tahun = 0; $bulan = 0;
            if (!empty($profil['tanggal'])) {
                [$fmt, $sort] = $this->parseTanggalLoose($profil['tanggal']);
                if ($sort) {
                    try {
                        $c = Carbon::parse($sort);
                        $tahun = (int)$c->format('Y');
                        $bulan = (int)$c->format('n');
                        $tgl   = $fmt ?: $tgl;
                    } catch (\Throwable $e) {}
                }
            }

            $out[] = [
                'nik'           => $nik,
                'nama'          => $profil['nama']      ?? '-',
                'kecamatan'     => $profil['kecamatan'] ?? '-',
                'kelurahan'     => $profil['kelurahan'] ?? '-',
                'tanggal'       => $tgl ?: '-',
                'tahun'         => $tahun,
                'bulan'         => $bulan,
                'jenis_bantuan' => $this->jenisToArray($profil['jenis_bantuan'] ?? []),
                '_src'          => 'master_only',
            ];

            $present[$nik] = true;
        }
    }

    protected function getMasterMap(): array
    {
        if ($this->cacheMasterMap !== null) return $this->cacheMasterMap;
        if (!$this->db) return $this->cacheMasterMap = [];

        $map = [];

        foreach (['penerima','Penerima','PENERIMA'] as $root) {
            try {
                $val = $this->db->getReference($root)->getValue() ?? [];
            } catch (\Throwable $e) {
                $val = [];
            }
            if (!is_array($val)) continue;

            // key-based (paling umum)
            foreach ($val as $k => $v) {
                $nikKey = preg_replace('/\D+/', '', (string)$k);
                if ($nikKey !== '' && strlen($nikKey) >= 8 && is_array($v)) {
                    $map[$nikKey] = $v;
                }
            }

            // field-based (jika key bukan NIK)
            $stack = [$val];
            while ($stack) {
                $cur = array_pop($stack);
                if (!is_array($cur)) continue;

                $nikField = $this->firstNonEmpty($cur, ['nik','NIK','Nik','detail.nik','identitas.nik']);
                $nikField = preg_replace('/\D+/', '', (string)$nikField);
                if ($nikField !== '' && strlen($nikField) >= 8) {
                    $map[$nikField] = $cur;
                }

                foreach ($cur as $vv) {
                    if (is_array($vv)) $stack[] = $vv;
                }
            }
        }

        return $this->cacheMasterMap = $map;
    }

    protected function profilFromRaw(array $r): array
    {
        $nama = $r['nama'] ?? ($r['nama_lengkap'] ?? null);

        $kecamatan = $this->firstNonEmpty($r, [
            'kecamatan','alamat.kecamatan','kec','kecamatan_nama','district','district_name'
        ]);

        $kelurahan = $this->firstNonEmpty($r, [
            'kelurahan','Kelurahan',
            'alamat.kelurahan','alamat.Kelurahan',
            'kel','Kel','desa','Desa',
            'alamat.desa','detail.kelurahan','detail.desa',
        ]);

        $alamat = $this->firstNonEmpty($r, [
            'alamat','detail.alamat','alamat.lengkap','address','alamat_jalan'
        ]);

        $rtrw = $this->firstNonEmpty($r, ['rtrw','rt_rw','rt/rw','RTRW','RtRw']);

        $tanggal = $this->firstVal($r, ['tanggal','created_at','date','waktu']);
        [$fmt]   = $this->parseTanggalLoose($tanggal);

        return [
            'nama'         => $nama ?: '-',
            'kecamatan'    => $kecamatan ?: '-',
            'kelurahan'    => $kelurahan ?: '-',
            'alamat'       => $alamat ?: '-',
            'rtrw'         => $rtrw ?: '-',
            'tanggal'      => $tanggal,
            'tanggal_fmt'  => $fmt ?: '-',
            'jenis_bantuan'=> $this->jenisToArray($r['jenis_bantuan'] ?? []),
        ];
    }

    /* =====================================================================
     | DETAIL & REKAP
     |===================================================================== */

    protected function getProfil(string $nik): ?array
    {
        if (array_key_exists($nik, $this->cacheProfil)) {
            return $this->cacheProfil[$nik];
        }
        if (!$this->db) return $this->cacheProfil[$nik] = null;

        // FIX: cek 3 root (penerima / Penerima / PENERIMA)
        $raw = null;
        foreach (['penerima','Penerima','PENERIMA'] as $root) {
            try {
                $tmp = $this->db->getReference($root.'/'.$nik)->getValue();
            } catch (\Throwable $e) {
                $tmp = null;
            }
            if (is_array($tmp)) { $raw = $tmp; break; }
        }

        if (!is_array($raw)) {
            // fallback: dari master map field-based
            $m = $this->getMasterMap();
            $raw = $m[$nik] ?? null;
        }

        if (!is_array($raw)) {
            return $this->cacheProfil[$nik] = null;
        }

        $profil = $this->profilFromRaw($raw);
        return $this->cacheProfil[$nik] = $profil;
    }

    protected function rekapJenisPeriode(string $nik): array
    {
        $labels = ['Atensi','PBI','PKH','Rastra','Sembako','Yapi'];
        $bucket = [];
        foreach ($labels as $L) {
            $bucket[$L] = ['status' => false, 'periode' => []];
        }

        $root = $this->getPeriodeRoot();
        if (!is_array($root) || empty($root)) return $bucket;

        foreach ($root as $tahunKey => $byMonth) {
            $tahun = (int)$tahunKey;
            if (!is_array($byMonth)) continue;

            foreach ($byMonth as $bulanKey => $listNikRaw) {
                $bulan = (int)$bulanKey;
                if (!is_array($listNikRaw)) continue;

                $nikMap = $this->extractLatestNikMapFromMonthNode($listNikRaw);
                if (!isset($nikMap[$nik])) continue;

                $payload = $nikMap[$nik];
                $jenis   = $this->jenisToArray(is_array($payload) ? ($payload['jenis_bantuan'] ?? []) : []);

                if (!$jenis) {
                    $profil = $this->getProfil($nik);
                    $jenis = $profil ? $this->jenisToArray($profil['jenis_bantuan'] ?? []) : [];
                }
                if (!$jenis) continue;

                $periode = strtoupper(Carbon::create()->month($bulan)->isoFormat('MMM')).' '.$tahun;

                foreach ($jenis as $j) {
                    $name = $this->normalizeJenis((string)$j);
                    if (!isset($bucket[$name])) $bucket[$name] = ['status' => false, 'periode' => []];
                    $bucket[$name]['status'] = true;
                    if (!in_array($periode, $bucket[$name]['periode'], true)) {
                        $bucket[$name]['periode'][] = $periode;
                    }
                }
            }
        }

        foreach ($bucket as &$v) $v['periode'] = $this->sortMonYearDesc($v['periode']);
        unset($v);

        return $bucket;
    }

    protected function latestTanggalFromPeriodIndex(string $nik): ?string
    {
        $root = $this->getPeriodeRoot();
        if (!is_array($root)) return null;

        $bestTs  = -1;
        $bestFmt = null;

        foreach ($root as $tahunKey => $byMonth) {
            $tahun = (int)$tahunKey;
            if (!is_array($byMonth)) continue;

            foreach ($byMonth as $bulanKey => $listNikRaw) {
                $bulan = (int)$bulanKey;
                if (!is_array($listNikRaw)) continue;

                $nikMap = $this->extractLatestNikMapFromMonthNode($listNikRaw);
                if (!isset($nikMap[$nik])) continue;

                $payload = $nikMap[$nik];
                if (!is_array($payload)) continue;

                $ts = $this->payloadTimestamp($payload);
                if ($ts > $bestTs) {
                    $bestTs = $ts;
                    [$fmt]  = $this->parseTanggalLoose($payload['tanggal'] ?? null);
                    $bestFmt = $fmt ?: sprintf('01/%02d/%04d', $bulan, $tahun);
                }
            }
        }

        return $bestFmt;
    }

    /* =====================================================================
     | PICK LATEST PAYLOAD (periode)
     |===================================================================== */

    protected function extractLatestNikMapFromMonthNode(array $raw): array
    {
        $out = [];

        foreach ($raw as $nikKey => $node) {
            $nik = preg_replace('/\D+/', '', (string)$nikKey);
            if ($nik === '' || strlen($nik) < 8) continue;

            $payload = $this->pickLatestPayload($node);
            if ($payload) $out[$nik] = $payload;
        }

        if (empty($out)) {
            $fallback = $this->extractNikMapFallback($raw);
            foreach ($fallback as $nik => $node) {
                $payload = $this->pickLatestPayload($node);
                if ($payload) $out[$nik] = $payload;
            }
        }

        return $out;
    }

    protected function pickLatestPayload(mixed $node): ?array
    {
        if (!is_array($node)) return null;

        if ($this->looksLikeRecord($node)) return $node;

        $best = null; $bestTs = -1;

        foreach ($node as $v) {
            if (!is_array($v)) continue;

            $cand = $this->looksLikeRecord($v) ? $v : $this->pickLatestPayload($v);
            if (!is_array($cand)) continue;

            $ts = $this->payloadTimestamp($cand);
            if ($ts >= $bestTs) {
                $bestTs = $ts;
                $best   = $cand;
            }
        }

        return $best;
    }

    protected function payloadTimestamp(array $r): int
    {
        foreach ([$r['updated_at'] ?? null, $r['tanggal'] ?? null, $r['created_at'] ?? null] as $src) {
            if (!$src) continue;
            try {
                return Carbon::parse((string)$src)->getTimestamp();
            } catch (\Throwable $e) {}
        }
        return -1;
    }

    /* =====================================================================
     | SCAN ROOTS
     |===================================================================== */

    protected function scanPenerimaRoots(): array
    {
        $out = [];
        if (!$this->db) return $out;

        foreach (['penerima','Penerima','PENERIMA'] as $root) {
            try {
                $rootVal = $this->db->getReference($root)->getValue() ?? [];
            } catch (\Throwable $e) {
                $rootVal = [];
            }
            if (!is_array($rootVal)) continue;

            $stack = [$rootVal];
            while ($stack) {
                $cur = array_pop($stack);
                if (!is_array($cur)) continue;

                // FIX: anggap record juga jika NIK ada di nested (detail.nik / identitas.nik)
                if ($this->looksLikeRecord($cur) || $this->firstNonEmpty($cur, ['detail.nik','identitas.nik']) !== null) {
                    $out[] = $cur;
                }

                foreach ($cur as $k => $v) {
                    if (is_array($v)) {
                        $digits = preg_replace('/\D+/', '', (string)$k);
                        if ($digits && !isset($v['nik'])) $v['nik'] = $digits;
                        $stack[] = $v;
                    }
                }
            }
        }

        return $out;
    }

    protected function looksLikeRecord(array $a): bool
    {
        $keys = [
            'nik','NIK','Nik',
            'nama','nama_lengkap','Nama','Nama Lengkap','NamaLengkap',
            'tanggal','Tanggal','tgl','created_at','date','waktu','tgl_penyaluran',
            'jenis','jenis_bantuan','Jenis','Jenis Bantuan',
            'alamat','Alamat','address',
            'kecamatan','kelurahan','rtrw',
        ];
        foreach ($keys as $k) {
            if (array_key_exists($k, $a)) return true;
        }
        // FIX: nested nik juga dianggap record
        return ($this->firstNonEmpty($a, ['detail.nik','identitas.nik']) !== null);
    }

    protected function extractNikMapFallback(mixed $node): array
    {
        $out   = [];
        $stack = [$node];

        while ($stack) {
            $cur = array_pop($stack);
            if (!is_array($cur)) continue;

            foreach ($cur as $k => $v) {
                $keyDigits = is_string($k) ? preg_replace('/\D+/', '', $k) : '';
                if ($keyDigits !== '' && strlen($keyDigits) >= 8) {
                    $out[$keyDigits] = is_array($v) ? $v : ['_val' => $v];
                    if (is_array($v)) $stack[] = $v;
                    continue;
                }

                if (is_array($v)) {
                    $fieldNik = preg_replace('/\D+/', '', (string)($v['nik'] ?? $this->dotGet($v,'detail.nik') ?? $this->dotGet($v,'identitas.nik') ?? ''));
                    if ($fieldNik !== '' && strlen($fieldNik) >= 8) {
                        $out[$fieldNik] = $v;
                    } else {
                        $stack[] = $v;
                    }
                }
            }
        }

        return $out;
    }

    /* =====================================================================
     | NORMALIZER, DATE, JENIS, HELPERS
     |===================================================================== */

    protected function normalizeRow(array $r): array
    {
        $nik = $this->firstNonEmpty($r, ['nik','NIK','Nik','detail.nik','identitas.nik']);
        $nik = preg_replace('/\D+/', '', (string)$nik);

        $nama = $this->firstNonEmpty($r, [
            'nama','Nama','nama_lengkap','Nama Lengkap','NamaLengkap','detail.nama','identitas.nama','profile.nama'
        ]);

        $kecamatan = $this->firstNonEmpty($r, [
            'kecamatan','Kecamatan','alamat.kecamatan','alamat.Kecamatan','kec','Kec','detail.kecamatan'
        ]);

        $kelurahan = $this->firstNonEmpty($r, [
            'kelurahan','Kelurahan',
            'alamat.kelurahan','alamat.Kelurahan',
            'kel','Kel',
            'desa','Desa',
            'alamat.desa',
            'detail.kelurahan','detail.desa',
        ]);

        $alamat = $this->firstNonEmpty($r, [
            'alamat','Alamat','Alamat Lengkap','alamat.lengkap','alamat.jalan','address','detail.alamat','detail.address','alamat.rumah'
        ]);

        $tanggalRaw = $this->firstVal($r, [
            'tanggal','Tanggal','tgl','tgl_penyaluran','detail.tanggal','created_at','date','waktu'
        ]);

        [$tanggalFmt, $tanggalSort, $bulan, $tahun] = $this->parseTanggalSmart($tanggalRaw, $r);

        $jenisArr = $this->jenisToArray($this->firstVal($r, [
            'jenis','Jenis','jenis_bantuan','Jenis Bantuan','detail.jenis'
        ]));

        return [
            'nik'          => $nik ?: '',
            'nama'         => $this->trimOrNull($nama),
            'kecamatan'    => $this->trimOrNull($kecamatan),
            'kelurahan'    => $this->trimOrNull($kelurahan),
            'alamat'       => $this->trimOrNull($alamat),
            'tanggal_fmt'  => $tanggalFmt ?: '-',
            'tanggal_sort' => $tanggalSort ?: '',
            'bulan'        => (int)$bulan,
            'tahun'        => (int)$tahun,
            'jenis_arr'    => $jenisArr,
            '_raw'         => $r,
        ];
    }

    protected function parseTanggalSmart($tanggalRaw, array $row): array
    {
        $candBulan = [
            $row['bulan'] ?? null, $row['Bulan'] ?? null,
            $row['month'] ?? null, $row['Month'] ?? null,
            $this->dotGet($row, 'periode.bulan'), $this->dotGet($row, 'Periode.bulan'),
        ];
        $candTahun = [
            $row['tahun'] ?? null, $row['Tahun'] ?? null,
            $row['year'] ?? null,  $row['Year'] ?? null,
            $this->dotGet($row, 'periode.tahun'), $this->dotGet($row, 'Periode.tahun'),
        ];

        $bulan = 0; $tahun = 0;

        foreach ($candBulan as $m) {
            if ($m !== null) {
                $mm = (int)preg_replace('/\D+/', '', (string)$m);
                if ($mm >= 1 && $mm <= 12) { $bulan = $mm; break; }
            }
        }

        foreach ($candTahun as $y) {
            if ($y !== null) {
                $yy = (int)preg_replace('/\D+/', '', (string)$y);
                if ($yy >= 1900 && $yy <= 2100) { $tahun = $yy; break; }
            }
        }

        [$tanggalFmt, $tanggalSort] = $this->parseTanggalLoose($tanggalRaw);

        if (($bulan === 0 || $tahun === 0) && $tanggalSort) {
            try {
                $c = Carbon::parse($tanggalSort);
                if ($bulan === 0) $bulan = (int)$c->format('n');
                if ($tahun === 0) $tahun = (int)$c->format('Y');
            } catch (\Throwable $e) {}
        }

        return [$tanggalFmt ?: '-', $tanggalSort ?: '', (int)$bulan, (int)$tahun];
    }

    protected function parseTanggalLoose($src): array
    {
        if (is_array($src)) {
            $d = $src['day'] ?? ($src['d'] ?? null);
            $m = $src['month'] ?? ($src['m'] ?? null);
            $y = $src['year'] ?? ($src['y'] ?? null);
            if ($d && $m && $y) {
                return [
                    sprintf('%02d/%02d/%04d', (int)$d, (int)$m, (int)$y),
                    sprintf('%04d-%02d-%02d', (int)$y, (int)$m, (int)$d),
                ];
            }
            return ['', ''];
        }

        try {
            if (!$src) return ['', ''];
            $c = Carbon::parse((string)$src);
            return [$c->format('d/m/Y'), $c->format('Y-m-d')];
        } catch (\Throwable $e) {
            return ['', ''];
        }
    }

    protected function jenisToArray($jenis): array
    {
        if (is_array($jenis)) {
            $out   = [];
            $stack = [$jenis];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $v) {
                    if (is_array($v)) { $stack[] = $v; continue; }
                    $s = trim((string)$v);
                    if ($s !== '') $out[] = $s;
                }
            }
            $m = [];
            foreach ($out as $s) $m[strtolower($s)] = $s;
            return array_values($m);
        }

        $s = trim((string)$jenis);
        return $s !== '' ? [$s] : [];
    }

    protected function normalizeJenis(string $s): string
    {
        $k   = strtolower(trim($s));
        $map = [
            'rastra'  => 'Rastra',
            'pbi'     => 'PBI',
            'pkh'     => 'PKH',
            'atensi'  => 'Atensi',
            'sembako' => 'Sembako',
            'yapi'    => 'Yapi',
        ];
        return $map[$k] ?? ucfirst($k);
    }

    protected function firstVal(array $arr, array $paths)
    {
        foreach ($paths as $p) {
            $v = $this->dotGet($arr, $p);
            if ($v !== null) return $v;
        }
        return null;
    }

    protected function firstNonEmpty(array $arr, array $paths): ?string
    {
        foreach ($paths as $p) {
            $v = $this->dotGet($arr, $p);
            if ($v === null) continue;
            $s = trim(is_scalar($v) ? (string)$v : '');
            if ($s !== '') return $s;
        }
        return null;
    }

    protected function dotGet(array $arr, string $path)
    {
        $keys = explode('.', $path);
        $cur  = $arr;
        foreach ($keys as $k) {
            if (!is_array($cur) || !array_key_exists($k, $cur)) return null;
            $cur = $cur[$k];
        }
        return $cur;
    }

    protected function trimOrNull($v): ?string
    {
        $s = trim((string)($v ?? ''));
        return $s === '' ? null : $s;
    }

    protected function sortMonYearDesc(array $periods): array
    {
        $map = ['JAN'=>1,'FEB'=>2,'MAR'=>3,'APR'=>4,'MEI'=>5,'JUN'=>6,'JUL'=>7,'AGU'=>8,'SEP'=>9,'OKT'=>10,'NOV'=>11,'DES'=>12];
        usort($periods, function ($a, $b) use ($map) {
            [$ma, $ya] = explode(' ', strtoupper(trim($a)).' ');
            [$mb, $yb] = explode(' ', strtoupper(trim($b)).' ');
            $ya = (int)$ya; $yb = (int)$yb;
            $ma = $map[$ma] ?? 0; $mb = $map[$mb] ?? 0;
            if ($ya !== $yb) return $yb <=> $ya;
            return $mb <=> $ma;
        });
        return $periods;
    }

    /* =====================================================================
     | FIREBASE CACHE HELPERS
     |===================================================================== */

    protected function getYearNode(int $tahun): array
    {
        if (isset($this->cacheYearNode[$tahun])) return $this->cacheYearNode[$tahun];

        try {
            $node = $this->db->getReference("penerima_periode/{$tahun}")->getValue() ?? [];
        } catch (\Throwable $e) {
            $node = [];
        }

        return $this->cacheYearNode[$tahun] = (is_array($node) ? $node : []);
    }

    protected function getPeriodeRoot(): array
    {
        if ($this->cachePeriodeRoot !== null) return $this->cachePeriodeRoot;

        try {
            $root = $this->db->getReference('penerima_periode')->getValue() ?? [];
        } catch (\Throwable $e) {
            $root = [];
        }

        return $this->cachePeriodeRoot = (is_array($root) ? $root : []);
    }
}
