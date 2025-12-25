<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Data Penerima</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; margin: 20px; }
        h3 { margin: 0 0 8px 0; padding: 0; }
        .meta { margin-bottom: 10px; font-size: 10px; }
        .meta span { margin-right: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #ddd; padding: 4px; font-size: 10px; vertical-align: top; text-align: left; word-wrap: break-word; word-break: break-word; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
@php
    $tahunRaw = $tahun ?? 0;
    $bulanRaw = $bulan ?? 0;

    $tahunIsAll = ((int)$tahunRaw === 0);
    $bulanIsAll = ((int)$bulanRaw === 0);

    $namaBulan = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
        7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];

    if ($tahunIsAll && $bulanIsAll) {
        $periodeLabel = 'Semua Tahun';
    } elseif (!$tahunIsAll && $bulanIsAll) {
        $periodeLabel = (string)$tahunRaw;
    } else {
        $b = (int)$bulanRaw;
        $periodeLabel = ($namaBulan[$b] ?? ('Bulan '.$b)) . ' ' . ($tahunIsAll ? 'Semua Tahun' : (string)$tahunRaw);
    }

    $toSafe = function ($v): string {
        if ($v === null) return '-';
        if (is_string($v)) {
            $s = trim($v);
            return $s === '' ? '-' : $s;
        }
        if (is_scalar($v)) return (string)$v;
        if (is_array($v)) {
            $flat = [];
            $stack = [$v];
            while ($stack) {
                $cur = array_pop($stack);
                foreach ($cur as $x) {
                    if (is_array($x)) $stack[] = $x;
                    else {
                        $s = trim((string)$x);
                        if ($s !== '') $flat[] = $s;
                    }
                }
            }
            return $flat ? implode(', ', $flat) : '-';
        }
        return (string)$v;
    };

    $tanggalFallback = function (array $r) use ($toSafe): string {
        $tgl = trim((string)($r['tanggal'] ?? ''));
        if ($tgl !== '' && $tgl !== '-' && $tgl !== '0') return $tgl;

        $yr = (int)($r['tahun'] ?? 0);
        $mo = (int)($r['bulan'] ?? 0);
        if ($yr > 0 && $mo >= 1 && $mo <= 12) {
            return sprintf('01/%02d/%04d', $mo, $yr);
        }
        return '-';
    };
@endphp

<h3>Laporan Data Penerima Bansos</h3>
<div class="meta">
    <span><strong>Tahun:</strong> {{ $periodeLabel }}</span>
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
                <td>{{ $tanggalFallback(is_array($r) ? $r : (array)$r) }}</td>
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
