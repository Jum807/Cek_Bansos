@extends('layouts.atasan')
@section('title','Kelola Akun Petugas')

@section('content')
<div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

  {{-- FLASH MESSAGE --}}
  @if (session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
      {{ session('success') }}
    </div>
  @endif

  @if (session('error'))
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ session('error') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      <ul class="list-disc list-inside space-y-1">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- HEADER --}}
  <div>
    <h1 class="text-xl sm:text-2xl font-bold text-[#112F91]">Kelola Akun Petugas</h1>
    {{-- Deskripsi di bawah judul DIHAPUS sesuai permintaan --}}
  </div>

  {{-- FORM TAMBAH PETUGAS --}}
  <div class="bg-white rounded-2xl shadow p-4 sm:p-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Tambah Petugas</h2>

    <form action="{{ route('atasan.petugas.store') }}" method="POST" class="space-y-4">
      @csrf
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- Username --}}
        <div class="sm:col-span-1">
          <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
          <input
            type="text"
            name="username"
            value="{{ old('username') }}"
            placeholder="Mis. jumi, budi01"
            class="w-full h-11 rounded-xl border border-gray-200 px-3 text-sm
                   focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>

        {{-- Password --}}
        <div class="sm:col-span-1">
          <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
          <div class="relative">
            <input
              id="password"
              type="password"
              name="password"
              placeholder="Minimal 6 karakter"
              class="w-full h-11 rounded-xl border border-gray-200 px-3 pr-10 text-sm
                     focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button type="button"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                    aria-label="Tampilkan/sembunyikan password"
                    data-toggle-password="password">
              {{-- Mata buka --}}
              <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              {{-- Mata tutup --}}
              <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 3l18 18"/>
                <path d="M10.585 10.585A2 2 0 0 0 12 14a2 2 0 0 0 1.414-.586"/>
                <path d="M9.88 4.25A10.78 10.78 0 0 1 12 4c7 0 11 8 11 8a16.86 16.86 0 0 1-2.11 3.19"/>
                <path d="M6.61 6.61C3.6 8.1 1 12 1 12a16.78 16.78 0 0 0 4.62 5.38"/>
              </svg>
            </button>
          </div>
        </div>

        {{-- Konfirmasi Password --}}
        <div class="sm:col-span-1">
          <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
          <div class="relative">
            <input
              id="password_confirmation"
              type="password"
              name="password_confirmation"
              placeholder="Ulangi password"
              class="w-full h-11 rounded-xl border border-gray-200 px-3 pr-10 text-sm
                     focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button type="button"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                    aria-label="Tampilkan/sembunyikan konfirmasi password"
                    data-toggle-password="password_confirmation">
              {{-- Mata buka --}}
              <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              {{-- Mata tutup --}}
              <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 3l18 18"/>
                <path d="M10.585 10.585A2 2 0 0 0 12 14a2 2 0 0 0 1.414-.586"/>
                <path d="M9.88 4.25A10.78 10.78 0 0 1 12 4c7 0 11 8 11 8a16.86 16.86 0 0 1-2.11 3.19"/>
                <path d="M6.61 6.61C3.6 8.1 1 12 1 12a16.78 16.78 0 0 0 4.62 5.38"/>
              </svg>
            </button>
          </div>
        </div>
      </div>

      {{-- Jabatan + Tombol Simpan --}}
      <div class="flex flex-col sm:flex-row sm:items-end gap-4">
        <div class="flex-1">
          <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan</label>
          <input
            type="text"
            name="jabatan"
            value="{{ old('jabatan') }}"
            class="w-full h-11 rounded-xl border border-gray-200 px-3 text-sm
                   focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>

        <div>
          <button type="submit"
                  class="inline-flex items-center justify-center px-6 h-11 rounded-xl
                         bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
            Simpan
          </button>
        </div>
      </div>
    </form>
  </div>

  {{-- DAFTAR AKUN PETUGAS --}}
  <div class="bg-white rounded-2xl shadow p-4 sm:p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-gray-800">Daftar Akun Petugas</h2>
      <span class="text-sm text-gray-500">
        Total: {{ count($rows ?? []) }} akun
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600">
          <tr>
            <th class="px-4 py-2 text-left font-semibold">Username</th>
            <th class="px-4 py-2 text-left font-semibold">Jabatan</th>
            <th class="px-4 py-2 text-left font-semibold">Status</th>
            <th class="px-4 py-2 text-left font-semibold">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @forelse($rows ?? [] as $r)
            @php
              $username = $r['username'] ?? '-';
              $jabatan  = $r['role'] ?? ($r['jabatan'] ?? 'petugas');
              $aktif    = (bool)($r['is_active'] ?? true);
            @endphp
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-2 align-middle">{{ $username }}</td>
              <td class="px-4 py-2 align-middle">{{ $jabatan }}</td>
              <td class="px-4 py-2 align-middle">
                @if($aktif)
                  <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                    Aktif
                  </span>
                @else
                  <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                    Nonaktif
                  </span>
                @endif
              </td>
              <td class="px-4 py-2 align-middle space-x-1">
                {{-- Toggle aktif/nonaktif --}}
                <form action="{{ route('atasan.petugas.toggle', $username) }}" method="POST" class="inline">
                  @csrf
                  <button type="submit"
                          class="inline-flex items-center px-3 py-1 rounded-xl border text-xs font-semibold
                                 {{ $aktif ? 'border-amber-400 text-amber-600 hover:bg-amber-50' : 'border-emerald-400 text-emerald-600 hover:bg-emerald-50' }}">
                    {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>

                {{-- Reset password --}}
                <form action="{{ route('atasan.petugas.reset', $username) }}" method="POST" class="inline">
                  @csrf
                  <button type="submit"
                          onclick="return confirm('Reset password akun {{ $username }} ke default (mis. 123456)?');"
                          class="inline-flex items-center px-3 py-1 rounded-xl border border-sky-400
                                 text-xs font-semibold text-sky-600 hover:bg-sky-50">
                    Reset
                  </button>
                </form>

                {{-- Hapus --}}
                <form action="{{ route('atasan.petugas.destroy', $username) }}" method="POST" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit"
                          onclick="return confirm('Hapus akun {{ $username }}?');"
                          class="inline-flex items-center px-3 py-1 rounded-xl border border-rose-400
                                 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                    Hapus
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                Belum ada akun petugas.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- Script untuk toggle mata password --}}
<script>
  (function () {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      const targetId  = btn.getAttribute('data-toggle-password');
      const input     = document.getElementById(targetId);
      if (!input) return;

      const eyeOpen   = btn.querySelector('[data-eye-open]');
      const eyeClosed = btn.querySelector('[data-eye-closed]');

      btn.addEventListener('click', function () {
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        if (eyeOpen && eyeClosed) {
          eyeOpen.classList.toggle('hidden', !isHidden);
          eyeClosed.classList.toggle('hidden', isHidden);
        }
      });
    });
  })();
</script>
@endsection
