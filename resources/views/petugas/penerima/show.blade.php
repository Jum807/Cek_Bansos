{{-- resources/views/petugas/penerima/show.blade.php --}}
@extends('layouts.app_petugas')
@section('title','Detail Penerima')

@php
  $tanggalStr = isset($row['tanggal']) && $row['tanggal']
      ? \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y')
      : '-';

  $rtrwStr = isset($row['rtrw']) && trim((string)$row['rtrw']) !== ''
      ? trim((string)$row['rtrw'])
      : '-';
@endphp

@section('content')
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-base sm:text-lg font-bold text-[#112F91]">Detail Penerima</h2>
    <a href="{{ url()->previous() }}" class="text-sm underline">Kembali</a>
  </div>

  <div class="max-w-5xl space-y-6">
    {{-- Kartu data utama --}}
    <div class="bg-white rounded-xl shadow p-5 sm:p-6">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <div class="text-xs text-gray-600">NIK</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $row['nik'] ?? '-' }}" disabled>
        </div>

        <div>
          <div class="text-xs text-gray-600">Nama</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $row['nama'] ?? '-' }}" disabled>
        </div>

        <div>
          <div class="text-xs text-gray-600">Kecamatan</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $row['kecamatan'] ?? '-' }}" disabled>
        </div>

        <div>
          <div class="text-xs text-gray-600">Kelurahan</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $row['kelurahan'] ?? '-' }}" disabled>
        </div>

        <div>
          <div class="text-xs text-gray-600">RT/RW</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $rtrwStr }}" disabled>
        </div>

        <div>
          <div class="text-xs text-gray-600">Tanggal</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $tanggalStr }}" disabled>
        </div>

        {{-- Alamat (SEKARANG 1 KOLOM, sejajar dengan kolom di atasnya) --}}
        <div>
          <div class="text-xs text-gray-600">Alamat</div>
          <input class="w-full border rounded px-3 py-2 bg-gray-50"
                 value="{{ $row['alamat'] ?? '-' }}" disabled>
        </div>
      </div>
    </div>

    {{-- Daftar jenis bantuan --}}
    <div class="bg-white rounded-xl shadow p-5 sm:p-6">
      <h3 class="font-semibold text-[#112F91] mb-3">Daftar Jenis Bantuan :</h3>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
        @foreach($rekapJenis as $namaJenis => $info)
          <div>
            <div class="font-semibold mb-1">{{ $namaJenis }}</div>
            <div class="text-sm">
              <div>
                Status :
                @if($info['status'])
                  <span class="text-green-600 font-semibold">Ya</span>
                @else
                  <span class="text-red-600 font-semibold">Tidak</span>
                @endif
              </div>
              <div class="mt-1">
                Periode :
                @if(!empty($info['periode']))
                  {{ implode(', ', $info['periode']) }}
                @else
                  -
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
@endsection
