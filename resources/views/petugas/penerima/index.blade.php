@extends('layouts.app_petugas')
@section('title','Data Penerima')

@php
  use Carbon\Carbon;
  $now = Carbon::now();

  // Baca parameter mentah (bisa angka atau "Semua")
  $tahunParam   = request('tahun', $tahun ?? $now->year);
  $bulanParam   = request('bulan', $bulan ?? $now->month);

  $tahunAktif   = strtolower((string)$tahunParam) === 'semua' ? 'Semua' : (int)$tahunParam;
  $bulanAktif   = strtolower((string)$bulanParam) === 'semua' ? 'Semua' : (int)$bulanParam;

  $qnikAktif    = request('nik', $qnik ?? '');
  $jenisAktif   = request('jenis', $jenisAktif ?? 'Semua');
  $daftarJenis  = $daftarJenis ?? [];
@endphp

@section('content')
  {{-- Judul + tombol kanan --}}
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
    <h2 class="text-lg font-semibold text-[#0F2C8C]">Data Penerima</h2>

    <div class="flex items-center gap-2">
      <a href="{{ route('petugas.penerima.cetak', request()->all()) }}"
         target="_blank"
         class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-white text-xs sm:text-sm shadow
                bg-[#ff4757] hover:brightness-95">
        Cetak PDF
      </a>

      {{-- Import CSV --}}
      <form action="{{ route('petugas.penerima.import') }}" method="POST" enctype="multipart/form-data"
            class="inline-flex items-center">
        @csrf
        <label class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-white text-xs sm:text-sm shadow
                      bg-[#1abc9c] hover:brightness-95 cursor-pointer">
          Import CSV
          <input type="file" name="file" accept=".csv" class="hidden" onchange="this.form.submit()">
        </label>
      </form>

      <a href="{{ route('petugas.penerima.create') }}"
         class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-white text-xs sm:text-sm shadow
                bg-[#6C5CE7] hover:brightness-95">
        + Add Customer
      </a>
    </div>
  </div>

  {{-- Notifikasi --}}
  @if(session('success'))
    <div class="mb-3 text-green-700 bg-green-50 border border-green-200 px-3 py-2 rounded">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">
      {{ $errors->first() }}
    </div>
  @endif

  {{-- Bar filter kompak (AUTO SUBMIT) --}}
  <form id="filterForm" method="GET" action="{{ route('petugas.penerima.index') }}" class="mb-3">
    <div class="flex flex-wrap items-end gap-2">
      {{-- Tahun --}}
      <div>
        <select id="filterTahun" name="tahun" class="border rounded px-2 py-1.5 text-sm">
          <option value="Semua" {{ $tahunAktif === 'Semua' ? 'selected' : '' }}>Semua</option>
          @for($t = $now->year; $t >= $now->year-6; $t--)
            <option value="{{ $t }}" {{ $tahunAktif === $t ? 'selected' : '' }}>
              {{ $t }}
            </option>
          @endfor
        </select>
      </div>

      {{-- Bulan --}}
      <div>
        <select id="filterBulan" name="bulan" class="border rounded px-2 py-1.5 text-sm">
          <option value="Semua" {{ $bulanAktif === 'Semua' ? 'selected' : '' }}>Semua</option>
          @for($b=1;$b<=12;$b++)
            <option value="{{ $b }}" {{ $bulanAktif === $b ? 'selected' : '' }}>
              {{ Carbon::create(null,$b,1)->locale('id')->isoFormat('MMMM') }}
            </option>
          @endfor
        </select>
      </div>

      {{-- Jenis Bantuan --}}
      <div>
        <select id="filterJenis" name="jenis" class="border rounded px-2 py-1.5 text-sm min-w-[160px]">
          <option value="Semua" {{ strtolower($jenisAktif)==='semua' ? 'selected' : '' }}>Semua</option>
          @foreach($daftarJenis as $j)
            @continue(strtolower($j)==='semua')
            <option value="{{ $j }}" {{ strtolower($j)===strtolower($jenisAktif) ? 'selected' : '' }}>
              {{ $j }}
            </option>
          @endforeach
        </select>
      </div>

      {{-- Spacer grow --}}
      <div class="flex-1"></div>

      {{-- Cari NIK --}}
      <div class="w-full sm:w-64">
        <div class="relative">
          <input id="filterNik"
                 name="nik"
                 value="{{ $qnikAktif }}"
                 placeholder="NIK"
                 autocomplete="off"
                 inputmode="numeric"
                 class="w-full border rounded pl-8 pr-3 py-1.5 text-sm">

          <svg class="w-4 h-4 absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400"
               viewBox="0 0 24 24" fill="currentColor">
            <path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM4 9.5C4 6.46 6.46 4 9.5 4S15 6.46 15 9.5 12.54 15 9.5 15 4 12.54 4 9.5z"/>
          </svg>
        </div>
      </div>

      {{-- Tombol submit fallback (hanya tampil jika JS off) --}}
      <noscript>
        <div>
          <button type="submit" class="px-3 py-1.5 rounded bg-blue-600 text-white text-sm">Terapkan</button>
        </div>
      </noscript>
    </div>
  </form>

  {{-- Tabel --}}
  <div class="bg-white rounded-xl shadow">
    <div class="overflow-x-auto">
      {{-- HANYA 5 KOLOM: NIK, Nama, Kecamatan, Tanggal, Aksi --}}
      <table class="w-full text-[13px] border-separate border-spacing-0 min-w-[760px]">
        <thead>
          <tr class="bg-[#F7F8FD] text-gray-600">
            <th class="px-4 py-2 border-b text-left w-14">NIK</th>
            <th class="px-4 py-2 border-b text-left">Nama Lengkap</th>
            <th class="px-4 py-2 border-b text-left">Kecamatan</th>
            <th class="px-4 py-2 border-b text-left">Tanggal</th>
            <th class="px-4 py-2 border-b text-left w-40">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse(($rows ?? []) as $r)
            <tr class="odd:bg-white even:bg-[#F9FAFF] hover:bg-[#F1F4FF] transition">
              <td class="px-4 py-2 border-b font-mono">
                {{ $r['nik'] ?? '-' }}
              </td>
              <td class="px-4 py-2 border-b">{{ $r['nama'] ?? '-' }}</td>
              <td class="px-4 py-2 border-b">{{ $r['kecamatan'] ?? '-' }}</td>
              <td class="px-4 py-2 border-b">
                {{ \Carbon\Carbon::parse($r['tanggal'] ?? now())->format('d/m/Y') }}
              </td>
              <td class="px-4 py-2 border-b">
                <div class="flex flex-wrap gap-3">
                  <a href="{{ route('petugas.penerima.edit',$r['nik']) }}" class="text-green-600 hover:underline">Edit</a>
                  <form method="POST" action="{{ route('petugas.penerima.destroy',$r['nik']) }}"
                        onsubmit="return confirm('Hapus {{ $r['nama'] ?? $r['nik'] }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                  </form>
                  <a href="{{ route('petugas.penerima.show',$r['nik']) }}" class="text-blue-600 hover:underline">Detail</a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-4 py-10 text-center text-gray-500">Tidak ada data.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    @if(isset($rows) && $rows instanceof \Illuminate\Pagination\LengthAwarePaginator)
      <div class="p-3">{{ $rows->withQueryString()->links('pagination::tailwind') }}</div>
    @endif
  </div>

  {{-- AUTO SUBMIT SCRIPT --}}
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form  = document.getElementById('filterForm');
      const tahun = document.getElementById('filterTahun');
      const bulan = document.getElementById('filterBulan');
      const jenis = document.getElementById('filterJenis');
      const nik   = document.getElementById('filterNik');

      if (!form) return;

      function submitClean() {
        // hanya "nik" yang boleh dibuang saat kosong, supaya URL tidak nyangkut nik=
        if (nik && nik.value.trim() === '') {
          // disable sementara agar tidak ikut terkirim
          nik.disabled = true;
          form.submit();
          return;
        }
        form.submit();
      }

      // Dropdown: submit langsung saat dipilih
      [tahun, bulan, jenis].forEach(el => {
        if (!el) return;
        el.addEventListener('change', () => submitClean());
      });

      // Input NIK: debounce agar tidak submit tiap karakter
      let t = null;
      if (nik) {
        nik.addEventListener('input', () => {
          clearTimeout(t);
          t = setTimeout(() => {
            // pastikan enabled sebelum submit jika ada isi
            nik.disabled = false;
            submitClean();
          }, 350);
        });

        // jika field sempat disabled karena kosong, saat user fokus/ketik lagi, enable kembali
        nik.addEventListener('focus', () => { nik.disabled = false; });
      }
    });
  </script>
@endsection
