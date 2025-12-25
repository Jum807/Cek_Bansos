@extends('layouts.app_petugas')
@section('title','Ganti Password')

@section('content')
@php
  /** @var \App\Models\User|null $u */
  $u = auth()->user();
  $rawName = $u->name ?? $u->nama ?? (session('username') ?? 'Petugas');
  $displayName = is_string($rawName) ? trim($rawName) : 'Petugas';
  $created = $u?->created_at;
  if ($created && !($created instanceof \Illuminate\Support\Carbon)) {
      try { $created = \Illuminate\Support\Carbon::parse($created); } catch (\Throwable $e) { $created = null; }
  }
@endphp

<div class="max-w-5xl mx-auto">
  {{-- Alerts --}}
  @if(session('status') || session('success'))
    <div class="mb-4 rounded-md bg-green-50 border border-green-200 p-3 text-green-800">
      {{ session('status') ?? session('success') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-md bg-red-50 border border-red-200 p-3 text-red-800">
      <ul class="list-disc list-inside text-sm">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- LEFT: Profile card --}}
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow p-6">
        <div class="flex items-center gap-4">
          {{-- avatar --}}
          <div class="w-14 h-14 rounded-full bg-[#E9F0FF] flex items-center justify-center ring-1 ring-[#0F2C8C]/10">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-[#0F2C8C]" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold text-[#0F2C8C]">{{ $displayName }}</h3>
            <div class="mt-1 inline-flex items-center gap-2">
              <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-[#E9F0FF] text-[#0F2C8C]">
                Petugas
              </span>
              @if(!empty($u?->username))
                <span class="text-xs text-gray-600">•</span>
                <span class="text-xs text-gray-700">
                  Username: <span class="font-medium">{{ $u->username }}</span>
                </span>
              @endif
            </div>
          </div>
        </div>

        <div class="mt-5 space-y-3 text-sm">
          @if(!empty($u?->email))
          <div class="flex items-center justify-between">
            <span class="text-gray-500">Email</span>
            <span class="font-medium">{{ $u->email }}</span>
          </div>
          @endif

          @if($created)
          <div class="flex items-center justify-between">
            <span class="text-gray-500">Akun dibuat</span>
            <span class="font-medium">{{ $created->format('d/m/Y') }}</span>
          </div>
          @endif

          {{-- Tips keamanan --}}
          <div class="mt-4 rounded-md bg-blue-50 border border-blue-200 p-3 text-blue-800">
            <p class="text-xs leading-relaxed">
              Tips: gunakan password unik minimal 8 karakter dengan huruf besar/kecil, angka, dan simbol.
              Jangan bagikan ke siapa pun.
            </p>
          </div>
        </div>
      </div>
    </div>

    {{-- RIGHT: Password form --}}
    <div class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow p-6">
        <div class="flex items-center gap-3 mb-4">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[#112F91]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 1115 0"/>
          </svg>
          <h2 class="text-lg font-bold text-[#112F91]">Ganti Password</h2>
        </div>

        <form method="POST" action="{{ route('petugas.profile.password.update') }}" class="space-y-4">
          @csrf
          @method('PUT')

          {{-- Password saat ini --}}
          <div>
            <label class="block text-sm mb-1 font-medium" for="current_password">Password saat ini</label>
            <div class="relative">
              <input id="current_password"
                     type="password"
                     name="current_password"
                     autocomplete="current-password"
                     required
                     class="w-full rounded-lg border px-3 pr-10 py-2
                            focus:outline-none focus:ring-2 focus:ring-[#2E5CB8]">
              <button type="button"
                      class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                      aria-label="Tampilkan/sembunyikan password"
                      data-toggle-password="current_password">
                {{-- eye open --}}
                <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                {{-- eye closed --}}
                <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M3 3l18 18"/>
                  <path d="M10.585 10.585A2 2 0 0 0 12 14a2 2 0 0 0 1.414-.586"/>
                  <path d="M9.88 4.25A10.78 10.78 0 0 1 12 4c7 0 11 8 11 8a16.86 16.86 0 0 1-2.11 3.19"/>
                  <path d="M6.61 6.61C3.6 8.1 1 12 1 12a16.78 16.78 0 0 0 4.62 5.38"/>
                </svg>
              </button>
            </div>
            @error('current_password')
              <div class="mt-1 text-xs text-red-600">{{ $message }}</div>
            @enderror
          </div>

          {{-- Password baru --}}
          <div>
            <label class="block text-sm mb-1 font-medium" for="new_password">Password baru</label>
            <div class="relative">
              <input id="new_password"
                     type="password"
                     name="new_password"
                     autocomplete="new-password"
                     required
                     class="w-full rounded-lg border px-3 pr-10 py-2
                            focus:outline-none focus:ring-2 focus:ring-[#2E5CB8]">
              <button type="button"
                      class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                      aria-label="Tampilkan/sembunyikan password baru"
                      data-toggle-password="new_password">
                <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M3 3l18 18"/>
                  <path d="M10.585 10.585A2 2 0 0 0 12 14a2 2 0 0 0 1.414-.586"/>
                  <path d="M9.88 4.25A10.78 10.78 0 0 1 12 4c7 0 11 8 11 8a16.86 16.86 0 0 1-2.11 3.19"/>
                  <path d="M6.61 6.61C3.6 8.1 1 12 1 12a16.78 16.78 0 0 0 4.62 5.38"/>
                </svg>
              </button>
            </div>
            <p class="mt-1 text-xs text-gray-500">
              Minimal 8 karakter, campuran huruf besar/kecil, angka, dan simbol.
            </p>
            @error('new_password')
              <div class="mt-1 text-xs text-red-600">{{ $message }}</div>
            @enderror
          </div>

          {{-- Konfirmasi password baru --}}
          <div>
            <label class="block text-sm mb-1 font-medium" for="new_password_confirmation">Konfirmasi password baru</label>
            <div class="relative">
              <input id="new_password_confirmation"
                     type="password"
                     name="new_password_confirmation"
                     autocomplete="new-password"
                     required
                     class="w-full rounded-lg border px-3 pr-10 py-2
                            focus:outline-none focus:ring-2 focus:ring-[#2E5CB8]">
              <button type="button"
                      class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                      aria-label="Tampilkan/sembunyikan konfirmasi password"
                      data-toggle-password="new_password_confirmation">
                <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                  <path d="M3 3l18 18"/>
                  <path d="M10.585 10.585A2 2 0 0 0 12 14a2 2 0 0 0 1.414-.586"/>
                  <path d="M9.88 4.25A10.78 10.78 0 0 1 12 4c7 0 11 8 11 8a16.86 16.86 0 0 1-2.11 3.19"/>
                  <path d="M6.61 6.61C3.6 8.1 1 12 1 12a16.78 16.78 0 0 0 4.62 5.38"/>
                </svg>
              </button>
            </div>
            @error('new_password_confirmation')
              <div class="mt-1 text-xs text-red-600">{{ $message }}</div>
            @enderror
          </div>

          <div class="pt-2">
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#2E5CB8] hover:bg-[#244da0] text-white font-medium shadow">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"/>
              </svg>
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- Script toggle mata password --}}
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
