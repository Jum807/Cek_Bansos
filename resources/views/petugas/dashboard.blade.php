{{-- resources/views/petugas/dashboard.blade.php --}}
@extends('layouts.app_petugas')
@section('title','Dashboard Petugas')

@section('content')
@php
    use Carbon\Carbon;

    $now   = $now ?? Carbon::now('Asia/Makassar');
    $tahun = (int)($tahun ?? ($filters['tahun'] ?? $now->year));

    // KPI
    $total       = (int)($total ?? 0);
    $jumlahJenis = (int)($jumlahJenis ?? 0);

    // Jenis dipilih (untuk label kanan grafik)
    $jenisAktifRaw = $filters['jenis'] ?? request('jenis', 'Semua');
    $jenisAktif    = is_string($jenisAktifRaw) ? $jenisAktifRaw : 'Semua';

    // Dropdown jenis (array string)
    $daftarJenis = $daftarJenis ?? [];
    if (!is_array($daftarJenis)) $daftarJenis = [(string) $daftarJenis];

    // Chart data
    $labelsKecamatan = $labelsKecamatan ?? [];
    $dataKecamatan   = $dataKecamatan   ?? [];
    $labelsGrowth    = $labelsGrowth    ?? [];
    $dataGrowth      = $dataGrowth      ?? [];
@endphp

<h1 class="sr-only">Dashboard Petugas</h1>

{{-- Kartu KPI (2 buah) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
  <div class="bg-white rounded-xl shadow p-4 sm:p-5 flex items-center justify-between">
    <div>
      <p class="text-sm text-gray-600">Total Penerima ({{ $tahun }})</p>
      <div class="text-3xl font-extrabold text-[#0A2E91]">{{ $total }}</div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center">
      <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
        <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
      </svg>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow p-4 sm:p-5 flex items-center justify-between">
    <div>
      <p class="text-sm text-gray-600">Jenis Bantuan Aktif</p>
      <div class="text-3xl font-extrabold text-[#0A2E91]">{{ $jumlahJenis }}</div>
    </div>
    <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center">
      <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
        <path d="M21 16V8l-8-4-8 4v8l8 4 8-4z"/>
      </svg>
    </div>
  </div>
</div>

{{-- Filter: Tahun & Jenis Bantuan (AUTO SUBMIT, lebih rapi) --}}
<form id="dashFilterForm" method="GET" class="bg-white rounded-xl shadow p-3 sm:p-4 mb-4">
  <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
    {{-- Tahun --}}
    <div class="md:col-span-1">
      <label class="block text-xs text-gray-600 mb-1">Tahun</label>
      <select id="dashTahun" name="tahun" class="w-full border rounded px-3 py-2">
        @for($y=$now->year; $y>=($now->year-6); $y--)
          <option value="{{ $y }}" {{ $y === $tahun ? 'selected' : '' }}>{{ $y }}</option>
        @endfor
      </select>
    </div>

    {{-- Jenis Bantuan (dibuat tidak sepanjang sebelumnya) --}}
    <div class="md:col-span-2">
      <label class="block text-xs text-gray-600 mb-1">Jenis Bantuan</label>
      <select id="dashJenis" name="jenis" class="w-full border rounded px-3 py-2">
        <option value="Semua" {{ strtolower($jenisAktif) === 'semua' ? 'selected' : '' }}>Semua</option>
        @foreach($daftarJenis as $j)
          @php $jStr = (string) $j; @endphp
          <option value="{{ $jStr }}" {{ strtolower($jStr) === strtolower($jenisAktif) ? 'selected' : '' }}>
            {{ $jStr }}
          </option>
        @endforeach
      </select>
    </div>

    {{-- Spacer supaya layout di md+ tetap rapi --}}
    <div class="md:col-span-1"></div>

    {{-- Tombol submit fallback: disembunyikan (JS tetap bisa click), dan tampil jika JS off --}}
    <button id="dashApplyBtn" type="submit" class="hidden">Terapkan</button>

    <noscript>
      <div class="md:col-span-4 flex justify-end">
        <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white">
          Terapkan
        </button>
      </div>
    </noscript>
  </div>
</form>

{{-- Grafik --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="bg-white rounded-xl shadow p-4">
    <h3 class="font-semibold text-[#112F91] mb-3 text-sm sm:text-base">
      Penerima per Kecamatan — {{ $tahun }}
    </h3>
    <div class="relative" style="height:260px">
      <canvas id="chartKecamatan"></canvas>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow p-4">
    <div class="flex items-center justify-between mb-3">
      <h3 class="font-semibold text-[#112F91] text-sm sm:text-base">
        Tren Bulanan ({{ $tahun }})
      </h3>
      <span class="text-xs text-gray-600">{{ ucfirst($jenisAktif) }}</span>
    </div>
    <div class="relative" style="height:260px">
      <canvas id="chartGrowth"></canvas>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // AUTO SUBMIT filter dashboard
  document.addEventListener('DOMContentLoaded', () => {
    const form  = document.getElementById('dashFilterForm');
    const tahun = document.getElementById('dashTahun');
    const jenis = document.getElementById('dashJenis');
    const btn   = document.getElementById('dashApplyBtn');

    if (!form || !tahun || !jenis) return;

    const apply = () => {
      // Menjaga perilaku sama seperti submit biasa
      if (btn) return btn.click();
      form.submit();
    };

    tahun.addEventListener('change', apply);
    jenis.addEventListener('change', apply);
  });

  const labelsKecamatan = @json($labelsKecamatan, JSON_THROW_ON_ERROR);
  const dataKecamatan   = @json($dataKecamatan, JSON_THROW_ON_ERROR);
  const labelsGrowth    = @json($labelsGrowth, JSON_THROW_ON_ERROR);
  const dataGrowth      = @json($dataGrowth, JSON_THROW_ON_ERROR);

  new Chart(document.getElementById('chartKecamatan'), {
    type: 'bar',
    data: {
      labels: labelsKecamatan,
      datasets: [{
        label: 'Jumlah',
        data: dataKecamatan,
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } }
      },
      plugins: { legend: { display: false } }
    }
  });

  new Chart(document.getElementById('chartGrowth'), {
    type: 'line',
    data: {
      labels: labelsGrowth,
      datasets: [{
        label: 'Jumlah',
        data: dataGrowth,
        fill: true,
        tension: .35,
        pointRadius: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });
</script>
@endsection
