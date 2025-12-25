@extends('layouts.app')
@section('title','Tambah Akun')

@section('content')
<div class="max-w-lg mx-auto py-4 sm:py-6">
  <div class="rounded-2xl border border-slate-200 shadow-sm bg-white overflow-hidden">
    {{-- Header card --}}
    <div class="bg-[#0A2E91] text-white text-center font-semibold py-3 text-base sm:text-lg">
      Tambah Akun
    </div>

    <div class="p-4 sm:p-5 space-y-3">
      {{-- Form Tambah Akun --}}
      <form action="{{ route('admin.data-admin.store') }}" method="post" class="space-y-3">
        @csrf

        {{-- Username --}}
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
          <input
            type="text"
            name="username"
            required
            value="{{ old('username') }}"
            pattern="[A-Za-z0-9_-]{3,50}"
            title="3–50 karakter: huruf, angka, -, _"
            class="w-full h-10 rounded-xl border border-gray-200 px-3 text-sm
                   focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          @error('username')
            <div class="text-rose-600 text-xs sm:text-sm mt-1">{{ $message }}</div>
          @enderror
        </div>

        {{-- Jabatan --}}
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan</label>
          <input
            type="text"
            name="jabatan"
            required
            value="{{ old('jabatan') }}"
            placeholder="mis. Kepala Bidang"
            class="w-full h-10 rounded-xl border border-gray-200 px-3 text-sm
                   focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          @error('jabatan')
            <div class="text-rose-600 text-xs sm:text-sm mt-1">{{ $message }}</div>
          @enderror
        </div>

        {{-- Password + ikon mata --}}
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
          <div class="relative">
            <input
              id="password"
              type="password"
              name="password"
              required
              minlength="4"
              class="w-full h-10 rounded-xl border border-gray-200 px-3 pr-10 text-sm
                     focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button
              type="button"
              onclick="togglePassword('password')"
              class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-gray-600"
            >
              {{-- Ikon mata (SVG) --}}
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                   class="w-5 h-5 pointer-events-none">
                <path
                  d="M12 5C7 5 3.3 8.1 2 12c1.3 3.9 5 7 10 7s8.7-3.1 10-7c-1.3-3.9-5-7-10-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"
                  fill="currentColor" />
              </svg>
            </button>
          </div>
          @error('password')
            <div class="text-rose-600 text-xs sm:text-sm mt-1">{{ $message }}</div>
          @enderror
        </div>

        {{-- Konfirmasi Password + ikon mata --}}
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
          <div class="relative">
            <input
              id="password_confirmation"
              type="password"
              name="password_confirmation"
              required
              minlength="4"
              class="w-full h-10 rounded-xl border border-gray-200 px-3 pr-10 text-sm
                     focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button
              type="button"
              onclick="togglePassword('password_confirmation')"
              class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-gray-600"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                   class="w-5 h-5 pointer-events-none">
                <path
                  d="M12 5C7 5 3.3 8.1 2 12c1.3 3.9 5 7 10 7s8.7-3.1 10-7c-1.3-3.9-5-7-10-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"
                  fill="currentColor" />
              </svg>
            </button>
          </div>
        </div>

        {{-- Tombol aksi --}}
        <div class="flex flex-col sm:flex-row justify-end gap-2 pt-2">
          <a href="{{ route('admin.data-admin.index') }}"
             class="inline-flex items-center justify-center px-4 h-10 rounded-xl
                    bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
            Batalkan
          </a>
          <button type="submit"
                  class="inline-flex items-center justify-center px-4 h-10 rounded-xl
                         bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
            Tambahkan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Script toggle show/hide password --}}
<script>
  function togglePassword(id) {
    const input = document.getElementById(id);
    if (!input) return;

    input.type = input.type === 'password' ? 'text' : 'password';
  }
</script>
@endsection
