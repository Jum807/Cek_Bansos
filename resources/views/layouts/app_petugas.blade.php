<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>@yield('title') | Petugas - Dinas Sosial Pare-Pare</title>

  {{-- Tailwind CDN + font Poppins --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

  <style>
    body{
      font-family:'Poppins',sans-serif;
      background:#F5F6FA;
    }
    .sidebar-gradient{
      background:linear-gradient(180deg,#2E57E8 0%,#0A2E91 100%);
    }
    .sidebar-shadow{
      box-shadow:2px 0 12px rgba(0,0,0,.06);
    }
  </style>
</head>
<body class="min-h-screen">

  {{-- HEADER fixed --}}
  <header class="fixed inset-x-0 top-0 h-16 bg-white border-b border-slate-200 z-50 shadow-sm">
    <div class="h-full max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-4 flex items-center justify-between">
      {{-- Kiri: hamburger + logo + judul --}}
      <div class="flex items-center gap-3">
        {{-- tombol hamburger (mobile) – SAMA seperti di admin --}}
        <button id="btnOpenSidebar"
                class="lg:hidden -ml-1 p-2 rounded-md hover:bg-gray-100"
                aria-label="Buka menu">
          <svg class="w-6 h-6 text-gray-700"
               fill="none"
               stroke="currentColor"
               stroke-width="2"
               viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>

        <img src="{{ asset('images/logo.png') }}"
             class="w-9 h-9 rounded-full border object-contain"
             alt="Logo">

        <span class="text-sm md:text-base font-semibold tracking-wide text-[#0F2C8C]">
          DINAS SOSIAL PARE-PARE
        </span>
      </div>

      {{-- Kanan: Profil / Ganti password --}}
      <div class="flex items-center gap-2">
        <a href="{{ route('petugas.profile.password.edit') }}"
           class="w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center
                  ring-1 ring-transparent hover:ring-[#0A2E91]/40
                  focus:outline-none focus:ring-2 focus:ring-[#0A2E91]"
           title="Ganti Password" aria-label="Ganti Password">
          <svg class="w-5 h-5 text-gray-800" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
          </svg>
        </a>
        <span class="font-semibold">{{ ucfirst(session('username') ?? 'Petugas') }}</span>
      </div>
    </div>
  </header>

  {{-- Backdrop drawer (mobile) --}}
  <div id="backdrop"
       class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden"></div>

  {{-- SIDEBAR --}}
  <aside id="sidebar"
         class="sidebar-gradient sidebar-shadow text-white w-72
                fixed top-16 left-0 bottom-0 z-40
                -translate-x-full transition-transform duration-200 ease-out
                lg:translate-x-0">
    <div class="h-full flex flex-col pt-3">
      {{-- Nav --}}
      <nav class="px-4 mt-1 space-y-2 flex-1 overflow-y-auto">
        @php
          $isDash  = request()->routeIs('petugas.dashboard');
          $isPn    = request()->routeIs('petugas.penerima.*');
          $isJenis = request()->routeIs('petugas.jenis.*');
        @endphp

        <a href="{{ route('petugas.dashboard') }}"
           class="group flex items-center gap-3 px-4 py-3 rounded-xl transition
                  {{ $isDash ? 'bg-[#E9F0FF] text-[#0A2E91] shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
          <svg class="w-5 h-5 {{ $isDash ? 'text-[#0A2E91]' : 'text-white/90 group-hover:text-white' }}"
               viewBox="0 0 24 24" fill="currentColor">
            <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
          </svg>
          <span class="font-semibold">Dashboard</span>
        </a>

        <a href="{{ route('petugas.penerima.index') }}"
           class="group flex items-center gap-3 px-4 py-3 rounded-xl transition
                  {{ $isPn ? 'bg-[#E9F0FF] text-[#0A2E91] shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
          <svg class="w-5 h-5 {{ $isPn ? 'text-[#0A2E91]' : 'text-white/90 group-hover:text-white' }}"
               viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
          </svg>
          <span class="font-semibold">Data Penerima</span>
        </a>

        @if(function_exists('route') && \Illuminate\Support\Facades\Route::has('petugas.jenis.index'))
          <a href="{{ route('petugas.jenis.index') }}"
             class="group flex items-center gap-3 px-4 py-3 rounded-xl transition
                    {{ $isJenis ? 'bg-[#E9F0FF] text-[#0A2E91] shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
            <svg class="w-5 h-5 {{ $isJenis ? 'text-[#0A2E91]' : 'text-white/90 group-hover:text-white' }}"
                 viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 2l9 4.5v10.5l-9 4.5-9-4.5V6.5z"/>
            </svg>
            <span class="font-semibold">Jenis Bantuan</span>
          </a>
        @endif
      </nav>

      {{-- Logout --}}
      <form action="{{ route('logout') }}" method="POST" class="px-4 pb-4 border-t border-white/10">
        @csrf
        <button type="submit"
                class="w-full text-left flex items-center gap-2 text-white/90 hover:text-white hover:underline">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M14 7l-5 5 5 5V7zM20 4h-6v2h4v12h-4v2h6z"/>
          </svg>
          <span>Log Out</span>
        </button>
      </form>
    </div>
  </aside>

  {{-- MAIN CONTENT --}}
  <main class="pt-16 lg:ml-72">
    <section class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto p-4 md:p-6">
      @yield('content')
    </section>
  </main>

  {{-- Drawer behavior untuk mobile --}}
  <script>
    (function(){
      const sidebar  = document.getElementById('sidebar');
      const backdrop = document.getElementById('backdrop');
      const openBtn  = document.getElementById('btnOpenSidebar');

      if (!sidebar || !openBtn) return;

      const open = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        if (backdrop) { backdrop.classList.remove('hidden'); }
        document.documentElement.classList.add('overflow-hidden');
      };

      const close = () => {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        if (backdrop) { backdrop.classList.add('hidden'); }
        document.documentElement.classList.remove('overflow-hidden');
      };

      openBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        open();
      });

      backdrop && backdrop.addEventListener('click', close);
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

      window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
          close();
        }
      });

      // Tutup sidebar ketika salah satu menu diklik (mode mobile)
      document.querySelectorAll('#sidebar a').forEach(a => {
        a.addEventListener('click', () => {
          if (window.innerWidth < 1024) close();
        });
      });
    })();
  </script>
</body>
</html>
