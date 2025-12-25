@extends('layouts.atasan')
@section('title','Dashboard Atasan')

@section('content')
<div class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-6 py-6 space-y-6">
  @php
    $tahunVal   = is_array($tahun ?? null) ? (int)($tahun[0] ?? now()->year) : (int)($tahun ?? now()->year);
    $totalTahun = (int)($totalTahun ?? 0);
    $jenisAktif = (int)($jenisAktif ?? 0);
  @endphp

  {{-- KARTU STATISTIK ATAS --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl shadow p-5 flex items-center justify-between">
      <div>
        <div class="text-gray-500">Total Penerima ({{ $tahunVal }})</div>
        <div class="mt-1 text-4xl font-bold">{{ $totalTahun }}</div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-gray-100 grid place-items-center">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
          <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
        </svg>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow p-5 flex items-center justify-between">
      <div>
        <div class="text-gray-500">Jenis Bantuan Aktif</div>
        <div class="mt-1 text-4xl font-bold">{{ $jenisAktif }}</div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-gray-100 grid place-items-center">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
          <path d="M3 3h18v6H3V3zm0 8h18v10H3V11z"/>
        </svg>
      </div>
    </div>
  </div>

  {{-- FILTER TAHUN (AUTO) --}}
  <form id="atasanDashFilterForm"
        method="get"
        action="{{ route('atasan.dashboard') }}"
        class="bg-white rounded-2xl shadow p-4 flex flex-wrap gap-3 items-end">

    <div>
      <label class="text-sm text-gray-500">Tahun</label>
      <select id="atasanDashTahun" name="tahun" class="form-select rounded-xl min-w-[120px]">
        @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
          <option value="{{ $y }}" @selected($tahunVal == $y)>{{ $y }}</option>
        @endfor
      </select>
    </div>

    {{-- Tombol fallback (disembunyikan) --}}
    <button id="atasanDashApplyBtn" type="submit" class="hidden">
      Terapkan
    </button>

    <noscript>
      <button class="px-5 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700">
        Terapkan
      </button>
    </noscript>
  </form>

  {{-- DUA CHART ATAS --}}
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl shadow p-4 h-[320px]">
      <div class="mb-2 font-semibold">Penerima per Kecamatan — {{ $tahunVal }}</div>
      <canvas id="chartKec" class="h-[260px]"></canvas>
    </div>

    <div class="bg-white rounded-2xl shadow p-4 h-[320px]">
      <div class="mb-2 font-semibold">Tren Bulanan ({{ $tahunVal }})</div>
      <canvas id="chartBulan" class="h-[260px]"></canvas>
    </div>
  </div>

  {{-- DISTRIBUSI JENIS BANTUAN (DIPERKECIL) --}}
  <div class="bg-white rounded-2xl shadow p-4 h-[300px] md:h-[320px]">
    <div class="mb-2 font-semibold">Distribusi Jenis Bantuan — {{ $tahunVal }}</div>
    <div class="h-[220px] md:h-[240px]">
      <canvas id="chartJenis"></canvas>
    </div>
  </div>
</div>

{{-- AUTO SUBMIT (Tahun berubah langsung submit) --}}
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const form  = document.getElementById('atasanDashFilterForm');
    const tahun = document.getElementById('atasanDashTahun');
    const btn   = document.getElementById('atasanDashApplyBtn');

    if (!form || !tahun) return;

    const apply = () => {
      if (btn) return btn.click();
      form.submit();
    };

    tahun.addEventListener('change', apply);
  });
</script>

{{-- CHART.JS --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // ==== RAW dari server ====
  const labelsKecamatanRaw = @json($labelsKecamatan ?? []);
  const dataKecamatanRaw   = @json($dataKecamatan ?? []);
  const dataBulanRaw       = @json($dataBulan ?? []);
  const labelsJenisRaw     = @json($labelsJenis ?? []);
  const dataJenisRaw       = @json($dataJenis ?? []);

  // ==== Normalizer: kebal object/array + pastikan numeric + panjang tertentu ====
  const toArray = (v) => {
    if (Array.isArray(v)) return v;
    if (v && typeof v === 'object') return Object.values(v);
    return [];
  };

  const toNumberArray = (v) => toArray(v).map(x => {
    const n = Number(x);
    return Number.isFinite(n) ? n : 0;
  });

  // Pastikan bulanan selalu 12 elemen (Jan..Des)
  const normalizeMonthly12 = (v) => {
    const arr = toArray(v);

    if (Array.isArray(arr) && arr.length === 12) {
      return arr.map(x => (Number.isFinite(Number(x)) ? Number(x) : 0));
    }

    const out = [];
    for (let i = 0; i < 12; i++) {
      const a = arr[i];
      const b = arr[i + 1];
      const pick = (a !== undefined) ? a : b;
      const n = Number(pick);
      out.push(Number.isFinite(n) ? n : 0);
    }
    return out;
  };

  const labelsKecamatan = toArray(labelsKecamatanRaw);
  const dataKecamatan   = toNumberArray(dataKecamatanRaw);
  const dataBulan       = normalizeMonthly12(dataBulanRaw);
  const labelsJenis     = toArray(labelsJenisRaw);
  const dataJenis       = toNumberArray(dataJenisRaw);

  // Bar per kecamatan
  new Chart(document.getElementById('chartKec'), {
    type: 'bar',
    data: {
      labels: labelsKecamatan,
      datasets: [{
        label: 'Jumlah',
        data: dataKecamatan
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

  // Tren bulanan
  new Chart(document.getElementById('chartBulan'), {
    type: 'line',
    data: {
      labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
      datasets: [{
        label: 'Jumlah',
        data: dataBulan,
        fill: true,
        tension: 0.3,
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

  // Distribusi jenis bantuan
  new Chart(document.getElementById('chartJenis'), {
    type: 'pie',
    data: {
      labels: labelsJenis.map((l, i) => `${l} (${dataJenis[i] ?? 0})`),
      datasets: [{
        data: dataJenis,
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' }
      }
    }
  });
</script>
@endsection
