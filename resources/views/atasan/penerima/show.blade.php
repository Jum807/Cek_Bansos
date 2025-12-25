{{-- resources/views/atasan/penerima/show.blade.php --}}
@extends('layouts.atasan')
@section('title','Detail Penerima')

@php
  // =========================
  // FIX: parsing tanggal aman
  // =========================
  $tanggalStr = '-';
  if (isset($row['tanggal']) && trim((string)$row['tanggal']) !== '') {
      $src = trim((string)$row['tanggal']);

      try {
          // Jika sudah d/m/Y (contoh: 27/06/2025) -> tampilkan langsung (TANPA Carbon::parse)
          if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $src)) {
              $tanggalStr = $src;

          // Jika Y-m-d atau Y-m-d H:i:s -> parse aman
          } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $src)) {
              $tanggalStr = \Carbon\Carbon::parse($src)->format('d/m/Y');

          // Jika d-m-Y -> convert via createFromFormat
          } elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $src)) {
              $tanggalStr = \Carbon\Carbon::createFromFormat('d-m-Y', $src)->format('d/m/Y');

          // Fallback terakhir: coba parse, kalau gagal tampilkan as-is
          } else {
              $tanggalStr = \Carbon\Carbon::parse($src)->format('d/m/Y');
          }
      } catch (\Throwable $e) {
          // Jangan bikin halaman crash, tampilkan nilai aslinya saja
          $tanggalStr = $src;
      }
  }

  // Coba ambil kelurahan dari beberapa kemungkinan key
  $kelurahanStr =
      $row['kelurahan']   ??   // ideal
      $row['kel']         ??   // kalau pernah disingkat
      $row['desa']        ??   // kalau disimpan sebagai desa
      ($row['kel_nama'] ?? null) ??
      '-';

  // RT/RW (mendukung beberapa kemungkinan struktur data)
  $rtrwStr = '-';
  if (isset($row['rtrw']) && trim((string)$row['rtrw']) !== '') {
      $rtrwStr = trim((string)$row['rtrw']);
  } elseif ((isset($row['rt']) && trim((string)$row['rt']) !== '') || (isset($row['rw']) && trim((string)$row['rw']) !== '')) {
      $rt = str_pad(trim((string)($row['rt'] ?? '')), 3, '0', STR_PAD_LEFT);
      $rw = str_pad(trim((string)($row['rw'] ?? '')), 3, '0', STR_PAD_LEFT);
      $rtrwStr = "{$rt}/{$rw}";
  }

  $alamatStr = isset($row['alamat']) && trim((string)$row['alamat']) !== ''
      ? trim((string)$row['alamat'])
      : '-';
@endphp

@section('content')
<div class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-4 sm:px-6 py-4 sm:py-6 space-y-6">

  {{-- HEADER --}}
  <div class="flex items-center justify-between">
    <h1 class="text-lg font-bold text-[#112F91]">Detail Penerima</h1>

    <a href="{{ url()->previous() }}"
       class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-200 bg-white
              text-xs sm:text-sm text-gray-700 hover:bg-gray-50">
      Kembali
    </a>
  </div>

  {{-- KARTU DATA UTAMA --}}
  <div class="bg-white rounded-2xl shadow p-4 sm:p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

      {{-- NIK --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">NIK</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $row['nik'] ?? '-' }}"
          disabled>
      </div>

      {{-- Nama Lengkap --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">Nama Lengkap</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $row['nama'] ?? '-' }}"
          disabled>
      </div>

      {{-- Kecamatan --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">Kecamatan</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $row['kecamatan'] ?? '-' }}"
          disabled>
      </div>

      {{-- Kelurahan --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">Kelurahan</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $kelurahanStr }}"
          disabled>
      </div>

      {{-- RT/RW --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">RT/RW</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $rtrwStr }}"
          disabled>
      </div>

      {{-- Tanggal --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">Tanggal</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $tanggalStr }}"
          disabled>
      </div>

      {{-- Alamat --}}
      <div>
        <div class="text-xs font-medium text-gray-600 mb-1">Alamat</div>
        <input
          class="w-full h-11 rounded-xl border border-gray-200 bg-gray-50 px-3 text-sm"
          value="{{ $alamatStr }}"
          disabled>
      </div>

    </div>
  </div>

  {{-- DAFTAR JENIS BANTUAN --}}
  <div class="bg-white rounded-2xl shadow p-4 sm:p-6">
    <h2 class="font-semibold text-[#112F91] mb-4 text-sm sm:text-base">
      Daftar Jenis Bantuan
    </h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6 text-sm">
      @foreach($rekapJenis as $namaJenis => $info)
        <div>
          <div class="font-semibold mb-1">{{ $namaJenis }}</div>
          <div>
            <div>
              Status :
              @if(!empty($info['status']))
                <span class="text-green-600 font-semibold">Ya</span>
              @else
                <span class="text-red-600 font-semibold">Tidak</span>
              @endif
            </div>
            <div class="mt-1">
              Periode :
              @if(!empty($info['periode']))
                {{ is_array($info['periode']) ? implode(', ', $info['periode']) : $info['periode'] }}
              @else
                -
              @endif
            </div>
          </div>
        </div>
      @endforeach

      @if(empty($rekapJenis))
        <div class="col-span-1 md:col-span-2 text-gray-500">
          Tidak ada data jenis bantuan.
        </div>
      @endif
    </div>
  </div>

</div>
@endsection
