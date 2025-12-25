<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PenerimaService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Dompdf\Dompdf;
use Dompdf\Options;

class PenerimaController extends Controller
{
    private PenerimaService $svc;

    public function __construct(PenerimaService $svc)
    {
        $this->svc = $svc;
    }

    /** Normalisasi: query bisa string/array/null */
    private function qScalar(Request $r, string $key, $default = null)
    {
        $v = $r->query($key, $default);
        if (is_array($v)) return $v[0] ?? $default;
        return $v;
    }

    private function normTahun(Request $r): int
    {
        
        if (!$r->query->has('tahun')) {
            return (int) now()->year;
        }

        $raw = $this->qScalar($r, 'tahun', 0);
        if (is_string($raw) && strtolower(trim($raw)) === 'semua') return 0;

        $tahun = (int) $raw;
        return $tahun > 0 ? $tahun : 0;
    }

    private function normBulan(Request $r): int
    {
        $raw = $this->qScalar($r, 'bulan', 0);
        if (is_string($raw) && strtolower(trim($raw)) === 'semua') return 0;

        $bulan = (int) $raw;
        return ($bulan >= 1 && $bulan <= 12) ? $bulan : 0;
    }

    public function index(Request $r)
    {
        $tahun = $this->normTahun($r);
        $bulan = $this->normBulan($r);

        $nik = trim((string) $this->qScalar($r, 'nik', ''));

        // Service mengembalikan array
        $rows = $this->svc->listFromPetugas(compact('tahun', 'bulan', 'nik'));

        // Pagination
        $perPage = (int) $this->qScalar($r, 'per_page', 10);
        if ($perPage < 5)  $perPage = 10;
        if ($perPage > 100) $perPage = 100;

        $page = LengthAwarePaginator::resolveCurrentPage();
        $collection = collect(is_array($rows) ? $rows : (array) $rows);

        $currentPageItems = $collection
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        // IMPORTANT: pastikan query untuk link pagination SELALU mengandung filter yang sedang aktif
        $queryForLinks = array_merge(
            $r->query(),
            [
                'tahun'    => $tahun,
                'bulan'    => $bulan,
                'nik'      => $nik,
                'per_page' => $perPage,
            ]
        );
        unset($queryForLinks['page']); // jangan dobel page

        $items = new LengthAwarePaginator(
            $currentPageItems,
            $collection->count(),
            $perPage,
            $page,
            [
                'path'  => $r->url(),
                'query' => $queryForLinks,
            ]
        );

        return view('atasan.penerima.index', compact('tahun', 'bulan', 'nik', 'items'));
    }

    public function show(string $nik)
    {
        $row = $this->svc->findByNikFromPetugas($nik);
        abort_unless($row, 404, 'Data penerima tidak ditemukan.');

        $rekapJenis = $row['rekapJenis'] ?? [];

        return view('atasan.penerima.show', compact('row', 'rekapJenis'));
    }

    /**
     * Cetak PDF data penerima (untuk atasan).
     */
    public function cetak(Request $r)
    {
        // Samakan normalisasi dengan index()
        $tahun = $this->normTahun($r);
        $bulan = $this->normBulan($r);

        $nikFilter = trim((string) $this->qScalar($r, 'nik', ''));

        $items = $this->svc->listFromPetugas([
            'tahun' => $tahun,
            'bulan' => $bulan,
            'nik'   => $nikFilter,
        ]);

        if ($items instanceof LengthAwarePaginator) {
            $rawRows = $items->items();
        } elseif ($items instanceof Collection) {
            $rawRows = $items->values()->all();
        } elseif (is_array($items)) {
            $rawRows = $items;
        } else {
            $rawRows = (array) $items;
        }

        $rows = [];

        foreach ($rawRows as $it) {
            $base = is_array($it) ? $it : (array) $it;

            $base['nik']       = (string) ($base['nik'] ?? '');
            $base['nama']      = $base['nama']      ?? '-';
            $base['kecamatan'] = $base['kecamatan'] ?? '-';

            if (!isset($base['tanggal']) && isset($base['_tanggal_fmt'])) {
                $base['tanggal'] = $base['_tanggal_fmt'];
            }

            $jb = $base['jenis_bantuan'] ?? ($base['jenis_arr'] ?? []);
            if (!is_array($jb)) {
                $jb = ($jb !== '' && $jb !== null) ? [$jb] : [];
            } else {
                $tmp = [];
                foreach ($jb as $v) {
                    if (is_array($v)) {
                        foreach ($v as $vv) {
                            $s = trim((string)$vv);
                            if ($s !== '') $tmp[] = $s;
                        }
                    } else {
                        $s = trim((string)$v);
                        if ($s !== '') $tmp[] = $s;
                    }
                }
                $jb = $tmp;
            }

            $m = [];
            foreach ($jb as $s) {
                $m[strtolower($s)] = $s;
            }
            $base['jenis_bantuan'] = array_values($m);

            $rows[] = $base;
        }

        $tahunFilter = $tahun > 0 ? $tahun : null;
        if ($tahunFilter !== null) {
            foreach ($rows as &$row) {
                $nikRow = preg_replace('/\D+/', '', (string)($row['nik'] ?? ''));
                if ($nikRow === '') {
                    $row['jenis_bantuan_tahun'] = $row['jenis_bantuan'] ?? [];
                    continue;
                }

                $jenisTahun = $this->svc->jenisAktifPadaTahun($nikRow, $tahunFilter);

                $row['jenis_bantuan_tahun'] = !empty($jenisTahun)
                    ? $jenisTahun
                    : ($row['jenis_bantuan'] ?? []);

                $row['jenis_bantuan'] = $row['jenis_bantuan_tahun'];
            }
            unset($row);
        }

        $html = view('atasan.penerima.cetak', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'rows'  => $rows,
            'qnik'  => $nikFilter, // kalau view cetak kamu butuh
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
            'data-penerima-atasan-%s-%s.pdf',
            $tahun ?: 'all',
            $bulan ?: 'all'
        );

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
