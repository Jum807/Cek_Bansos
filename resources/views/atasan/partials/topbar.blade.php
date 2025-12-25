<header class="fixed top-0 left-0 right-0 z-40 bg-white/90 backdrop-blur border-b">
  <div class="h-16 max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-6 flex items-center">
    {{-- Brand kiri melebar, satu baris --}}
    <div class="flex items-center gap-3 flex-1 min-w-0">
      <img src="{{ asset('logo.png') }}" alt="Logo" class="h-8 w-8 rounded-full object-contain">
      <div class="text-[#112F91] font-semibold tracking-wide whitespace-nowrap overflow-hidden text-ellipsis text-lg md:text-xl">
        DINAS SOSIAL PARE-PARE
      </div>
    </div>

    @php
      // Nama tampilan
      $displayName = \Illuminate\Support\Str::title(
        session('nama') ?? session('username')
        ?? (is_array(session('user') ?? null) ? (session('user')['name'] ?? null) : null)
        ?? 'Pengguna'
      );

      // Deteksi role dari session atau dari prefix URL saat ini
      $roleFromSession = session('role') ?? (is_array(session('user') ?? null) ? (session('user')['role'] ?? null) : null);
      $role = in_array($roleFromSession, ['atasan','petugas']) ? $roleFromSession
            : (request()->is('atasan*') ? 'atasan' : (request()->is('petugas*') ? 'petugas' : null));

      // Tentukan route ganti password per role
      $routeName = $role ? "{$role}.profile.password.edit" : null;
      $passwordUrl = ($routeName && \Illuminate\Support\Facades\Route::has($routeName))
          ? route($routeName)
          : null;
    @endphp

    <div class="flex items-center gap-3 ml-6">
      <div class="text-sm text-gray-800">{{ $displayName }}</div>

      @if($passwordUrl)
        {{-- Ikon profil sebagai LINK ke halaman Ganti Password --}}
        <a href="{{ $passwordUrl }}"
           class="w-9 h-9 rounded-full bg-gray-200 grid place-items-center text-gray-700 hover:ring-2 ring-indigo-500 transition"
           title="Ganti Password">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M12 2.25a9.75 9.75 0 100 19.5 9.75 9.75 0 000-19.5zM12 6.75a3 3 0 110 6 3 3 0 010-6zm-6.192 9.861a7.5 7.5 0 0112.384 0A7.477 7.477 0 0112 19.5a7.477 7.477 0 01-6.192-2.889z" clip-rule="evenodd"/>
          </svg>
        </a>
      @else
        {{-- Fallback: tampilkan ikon non-link (mis. untuk admin/guest) --}}
        <div class="w-9 h-9 rounded-full bg-gray-200 grid place-items-center text-gray-700">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M12 2.25a9.75 9.75 0 100 19.5 9.75 9.75 0 000-19.5zM12 6.75a3 3 0 110 6 3 3 0 010-6zm-6.192 9.861a7.5 7.5 0 0112.384 0A7.477 7.477 0 0112 19.5a7.477 7.477 0 01-6.192-2.889z" clip-rule="evenodd"/>
          </svg>
        </div>
      @endif
    </div>
  </div>
</header>
