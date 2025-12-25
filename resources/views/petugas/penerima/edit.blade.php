{{-- resources/views/petugas/penerima/edit.blade.php --}}
@extends('layouts.app_petugas')
@section('title','Edit Penerima')

@php
  $selected = $row['jenis_bantuan'] ?? [];
  if (!is_array($selected)) {
      $selected = $selected !== '' ? [$selected] : [];
  }
  $jenis = $jenis ?? [];
@endphp

@section('content')
  <div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-base sm:text-lg font-bold text-[#112F91]">Edit Penerima</h2>
      <a href="{{ route('petugas.penerima.index') }}" class="text-sm underline">Kembali</a>
    </div>

    @if(session('error'))
      <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
      <div class="bg-[#2E5CB8] text-white text-center font-semibold py-3">Form Edit Penerima</div>

      <form method="POST" action="{{ route('petugas.penerima.update',$row['nik']) }}" class="p-6 space-y-4">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">NIK</label>
            <input value="{{ $row['nik'] }}" disabled class="w-full border rounded px-3 py-2 bg-gray-50 text-gray-700">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
            <input name="nama" value="{{ old('nama',$row['nama'] ?? '') }}" required class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('nama') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Kecamatan <span class="text-red-500">*</span></label>
            <input name="kecamatan" value="{{ old('kecamatan',$row['kecamatan'] ?? '') }}" required class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('kecamatan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Kelurahan <span class="text-red-500">*</span></label>
            <input name="kelurahan" value="{{ old('kelurahan',$row['kelurahan'] ?? '') }}" required class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('kelurahan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">RT/RW (opsional)</label>
            <input name="rtrw" value="{{ old('rtrw',$row['rtrw'] ?? '') }}" class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200" placeholder="001/002">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Alamat lengkap</label>
            <input name="alamat" value="{{ old('alamat',$row['alamat'] ?? '') }}" class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
          </div>
        </div>

        <div>
          <label class="block text-sm text-gray-700 mb-1">Jenis Bantuan <span class="text-red-500">*</span></label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-2 gap-x-6">
            @forelse($jenis as $j)
              <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="jenis_bantuan[]" value="{{ $j }}"
                       @checked(in_array($j, (array)old('jenis_bantuan',$selected), true))
                       class="rounded border-gray-300">
                <span>{{ $j }}</span>
              </label>
            @empty
              <p class="text-sm text-gray-500">Belum ada daftar jenis bantuan.</p>
            @endforelse
          </div>
          @error('jenis_bantuan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Tanggal</label>
            <input type="date" name="tanggal"
                   value="{{ old('tanggal', isset($row['tanggal']) ? \Carbon\Carbon::parse($row['tanggal'])->format('Y-m-d') : '') }}"
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
          </div>
        </div>

        <div class="pt-2 flex items-center justify-end gap-2">
          <a href="{{ route('petugas.penerima.index') }}" class="px-4 py-2 rounded-md bg-[#e74c3c] text-white hover:brightness-95">Batalkan</a>
          <button class="px-4 py-2 rounded-md bg-[#2E5CB8] text-white hover:brightness-95">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
@endsection
