@extends('layouts.app_petugas')
@section('title','Tambah Jenis Bantuan')

@section('content')
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-base sm:text-lg font-bold text-[#112F91]">Tambah Jenis Bantuan</h2>
    <a href="{{ route('petugas.jenis.index') }}"
       class="text-sm text-[#2E5CB8] hover:underline">← Kembali</a>
  </div>

  @if ($errors->any())
    <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">
      <ul class="list-disc list-inside">
        @foreach ($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif
  @if (session('error'))
    <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">
      {{ session('error') }}
    </div>
  @endif

  <form method="POST"
        action="{{ route('petugas.jenis.store') }}"
        class="bg-white rounded-md shadow p-4 space-y-4">
    @csrf

    {{-- Nama Jenis Bantuan --}}
    <div>
      <label class="block text-sm text-gray-700">
        Nama Jenis Bantuan <span class="text-red-500">*</span>
      </label>
      <input type="text"
             name="nama"
             value="{{ old('nama') }}"
             class="mt-1 w-full border rounded-md px-3 py-2"
             placeholder="mis. PKH, PBI, Rastra, Atensi"
             required>
      @error('nama')
        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
      @enderror
    </div>

    {{-- Kategori (WAJIB) --}}
    <div>
      <label class="block text-sm text-gray-700">
        Kategori <span class="text-red-500">*</span>
      </label>
      <input type="text"
             name="kategori"
             value="{{ old('kategori') }}"
             list="kategori-sugesti"
             class="mt-1 w-full border rounded-md px-3 py-2"
             placeholder="mis. Disabilitas &amp; Lansia / Pangan Pokok / Kesehatan (BPJS)"
             required>
      <datalist id="kategori-sugesti">
        <option value="Disabilitas &amp; Lansia"></option>
        <option value="Kesehatan (BPJS)"></option>
        <option value="Keluarga Miskin (Kondisional)"></option>
        <option value="Pangan Pokok"></option>
      </datalist>
      <p class="text-xs text-gray-500 mt-1">
        Wajib diisi. Nilai ini akan tampil di kolom “Kategori”.
      </p>
      @error('kategori')
        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
      @enderror
    </div>

    <div class="flex items-center gap-2">
      <button type="submit"
              class="px-4 py-2 rounded-md bg-[#2E5CB8] hover:bg-[#244da0] text-white text-sm">
        Simpan
      </button>
      <a href="{{ route('petugas.jenis.index') }}"
         class="px-4 py-2 rounded-md border text-sm">
        Batal
      </a>
    </div>
  </form>
@endsection
