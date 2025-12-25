<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Data Penerima</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            margin: 20px;
        }
        h3 {
            margin: 0 0 8px 0;
            padding: 0;
        }
        .meta {
            margin-bottom: 10px;
            font-size: 10px;
        }
        .meta span {
            margin-right: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 4px;
            font-size: 10px;
            vertical-align: top;
            text-align: left;
            word-wrap: break-word;
            word-break: break-word;
        }
        th {
            background: #f3f4f6;
        }
    </style>
</head>
<body>
@php
    // Normalisasi nilai tahun & bulan yang dikirim dari controller
    $tahunRaw = $tahun ?? 'Semua';
    $bulanRaw = $bulan ?? 'Semua';

    $tahunIsAll = (strtolower((string)$tahunRaw) === 'semua' || (int)$tahunRaw === 0);
    $bulanIsAll = (strtolower((string)$bulanRaw) === 'semua' || (int)$bulanRaw === 0);

    $namaBulan = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
        7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];

    if ($bulanIsAll) {
        $periodeLabel = $tahunIsAll ? 'Semua Tahun' : (string)$tahunRaw;
    } else {
        $tahunLabel = $tahunIsAll ? 'Semua Tahun' : (string)$tahunRaw;
        $b = (int)$bulanRaw;
        $bulanLabel = $namaBulan[$b] ?? ('Bulan ' . $bulanRaw);
        $periodeLabel = $bulanLabel . ' ' . $tahunLabel;
    }

    // Helper aman untuk merender nilai (array → string, null → "-")
    $toSafe = function ($v): string {
        if ($v === null) return '-';
        if (is_scalar($v)) {
            $s = trim((string)$v);
            return $s === '' ? '-' : $s;
        }
        if (is_array($v)) {
            $flat = [];
            $stack = [$v];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $x) {
                    if (is_array($x)) {
                        $stack[] = $x;
                    } elseif ($x !== null && trim((string)$x) !== '') {
                        $flat[] = (string) $x;
                    }
                }
            }
            return $flat ? implode(', ', $flat) : '-';
        }
        $s = trim((string)$v);
        return $s === '' ? '-' : $s;
    };

    /**
     * Format tanggal agar konsisten: d/m/Y
     * Mendukung input:
     * - Y-m-d (2025-01-22)
     * - d/m/Y (22/01/2025) atau d-m-Y
     * - tipe lain yang bisa diparse Carbon
     */
    $fmtTanggal = function ($v) use ($toSafe): string {
        $raw = $toSafe($v);
        if ($raw === '-' || $raw === '') return '-';

        // jika ada waktu (YYYY-MM-DD HH:MM:SS), ambil tanggalnya saja
        $raw = trim(explode(' ', $raw)[0]);

        try {
            // 1) format ISO: Y-m-d
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $raw)->format('d/m/Y');
            }

            // 2) format lokal: d/m/Y
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $raw)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $raw)->format('d/m/Y');
            }

            // 3) format lokal: d-m-Y
            if (preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $raw)) {
                return \Carbon\Carbon::createFromFormat('d-m-Y', $raw)->format('d/m/Y');
            }

            // 4) fallback parse umum
            return \Carbon\Carbon::parse($raw)->format('d/m/Y');
        } catch (\Throwable $e) {
            return $raw; // kalau gagal parse, tampilkan apa adanya agar tidak kosong
        }
    };
@endphp

<h3>Laporan Data Penerima Bansos</h3>
<div class="meta">
    <span><strong>Periode:</strong> {{ $periodeLabel }}</span>
    @if(!empty($qnik))
        <span><strong>Filter NIK:</strong> {{ $qnik }}</span>
    @endif
    @if(!empty($jenis) && strtolower($jenis) !== 'semua')
        <span><strong>Jenis Bantuan:</strong> {{ $jenis }}</span>
    @endif
</div>

<table>
    <thead>
        <tr>
            <th style="width:5%;">No</th>
            <th style="width:20%;">NIK</th>
            <th style="width:18%;">Nama</th>
            <th style="width:14%;">Kecamatan</th>
            <th style="width:10%;">Kelurahan</th>
            <th style="width:18%;">Jenis Bantuan</th>
            <th style="width:15%;">Tanggal</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $idx => $r)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $toSafe($r['nik'] ?? null) }}</td>
                <td>{{ $toSafe($r['nama'] ?? null) }}</td>
                <td>{{ $toSafe($r['kecamatan'] ?? null) }}</td>
                <td>{{ $toSafe($r['kelurahan'] ?? null) }}</td>
                <td>{{ $toSafe($r['jenis_bantuan'] ?? null) }}</td>
                <td>{{ $fmtTanggal($r['tanggal'] ?? null) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align:center;">Tidak ada data.</td>
            </tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
