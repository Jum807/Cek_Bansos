<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Laporan Data Penerima – {{ $bulan }}/{{ $tahun }}</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 12px;
      margin: 20px;
    }
    h3 {
      margin: 0 0 8px 0;
      padding: 0;
    }
    .meta {
      margin-bottom: 10px;
      font-size: 11px;
    }
    .meta span {
      margin-right: 10px;
    }
    table {
      border-collapse: collapse;
      width: 100%;
    }
    th, td {
      border: 1px solid #ddd;
      padding: 6px;
      font-size: 11px;
      text-align: left;
    }
    th {
      background: #f3f3f3;
    }
    @media print {
      .noprint { display: none; }
    }
  </style>
</head>
<body>
@php
    $bulanLower = strtolower((string) $bulan);
    $tahunLower = strtolower((string) $tahun);

    if ($bulanLower === 'semua') {
        $bulanText = 'Semua Bulan';
    } elseif (is_numeric($bulan)) {
        try {
            $bulanText = \Carbon\Carbon::create(null, (int)$bulan, 1)
                ->locale('id')
                ->isoFormat('MMMM');
        } catch (\Throwable $e) {
            $bulanText = (string) $bulan;
        }
    } else {
        $bulanText = (string) $bulan;
    }

    $tahunText = $tahunLower === 'semua' ? 'Semua Tahun' : (string) $tahun;
@endphp

<button class="noprint" onclick="window.print()">Print</button>

<h3>Laporan Data Penerima Bansos</h3>
<div class="meta">
  <span><strong>Periode:</strong> {{ $bulanText }} {{ $tahunText }}</span>
</div>

<table>
  <thead>
    <tr>
      <th style="width:40px;">No</th>
      <th style="width:130px;">NIK</th>
      <th>Nama</th>
      <th style="width:140px;">Kecamatan</th>
      <th style="width:150px;">Jenis Bantuan</th>
      <th style="width:90px;">Tanggal</th>
    </tr>
  </thead>
  <tbody>
    @forelse($rows as $index => $r)
      @php
          // Pastikan semua jadi string agar aman untuk htmlspecialchars
          $nik   = isset($r['nik'])       ? (string) $r['nik']       : '-';
          $nama  = isset($r['nama'])      ? (string) $r['nama']      : '-';
          $kec   = isset($r['kecamatan']) ? (string) $r['kecamatan'] : '-';

          $jbVal = $r['jenis_bantuan'] ?? '';
          if (is_array($jbVal)) {
              $jbVal = implode(', ', array_map('strval', $jbVal));
          }
          $jenis = $jbVal !== '' ? (string) $jbVal : '-';

          $tglRaw = $r['tanggal'] ?? '';
          if ($tglRaw) {
              try {
                  $tglFmt = \Carbon\Carbon::parse($tglRaw)->format('d/m/Y');
              } catch (\Throwable $e) {
                  $tglFmt = (string) $tglRaw;
              }
          } else {
              $tglFmt = '-';
          }
      @endphp
      <tr>
        <td>{{ $index + 1 }}</td>
        <td>{{ $nik }}</td>
        <td>{{ $nama }}</td>
        <td>{{ $kec }}</td>
        <td>{{ $jenis }}</td>
        <td>{{ $tglFmt }}</td>
      </tr>
    @empty
      <tr>
        <td colspan="6" style="text-align:center">Tidak ada data.</td>
      </tr>
    @endforelse
  </tbody>
</table>

</body>
</html>
