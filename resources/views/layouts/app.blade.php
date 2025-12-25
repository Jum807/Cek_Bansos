<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title') | Dinas Sosial Pare-Pare</title>

  {{-- Tailwind --}}
  <script src="https://cdn.tailwindcss.com"></script>

  {{-- Google Fonts --}}
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

  <style>
    body{
      font-family:'Poppins',sans-serif;
      background-color:#F4F5F7;
    }
    .sidebar-gradient{
      background:linear-gradient(180deg,#1349B8 0%,#0A2E91 100%);
    }
    .sidebar-shadow{
      box-shadow:2px 0 12px rgba(0,0,0,.06);
    }
    .icon{
      width:18px;
      height:18px;
    }
  </style>
</head>
<body class="min-h-screen">

  @php
    // Helper aman untuk teks
    if (!function_exists('toTextSafe')) {
        function toTextSafe($v): string {
            if ($v === null) return '—';
            if (is_scalar($v)) return e((string)$v);
            if (is_array($v)) {
                $flat = [];
                $stack = [$v];
                while ($stack) {
                    $cur = array_pop($stack);
                    foreach ($cur as $val) {
                        if (is_array($val)) $stack[] = $val;
                        elseif ($val !== null && $val !== '') $flat[] = e((string)$val);
                    }
                }
                return $flat ? implode(', ', $flat) : '—';
            }
            return e((string)$v);
        }
    }

    // Username aman
    $usernameRaw  = session('username') ?? session('nama') ?? 'Admin';
    $usernameSafe = toTextSafe($usernameRaw);
    if (function_exists('mb_substr')) {
        $usernameSafe = mb_strlen($usernameSafe) > 0
            ? mb_strtoupper(mb_substr($usernameSafe,0,1)).mb_substr($usernameSafe,1)
            : $usernameSafe;
    } else {
        $usernameSafe = ucfirst($usernameSafe);
    }

    // State menu aktif
    $isDash  = request()->routeIs('admin.dashboard');
    $isAdmin = request()->routeIs('admin.data-admin.*');
  @endphp

  {{-- HEADER --}}
  <header class="fixed inset-x-0 top-0 h-16 bg-white border-b shadow-sm z-50">
    <div class="h-full max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-4 flex items-center justify-between">
      {{-- Kiri --}}
      <div class="flex items-center gap-3">
        <button id="btnOpenSidebar"
                class="lg:hidden -ml-1 p-2 rounded-md hover:bg-gray-100"
                aria-label="Buka menu">
          <svg class="w-6 h-6 text-gray-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>

        <img src="{{ asset('images/logo.png') }}" alt="Logo"
             class="w-9 h-9 rounded-full border border-gray-300">
        <span class="text-sm md:text-base font-semibold tracking-wide text-[#0A2E91]">
          DINAS SOSIAL PARE-PARE
        </span>
      </div>

      {{-- Kanan --}}
      <div class="flex items-center gap-2 text-gray-700">
        <div class="w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
          </svg>
        </div>
        <span class="font-semibold text-sm md:text-base">{{ $usernameSafe }}</span>
      </div>
    </div>
  </header>

  {{-- BACKDROP (mobile) --}}
  <div id="backdrop" class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden"></div>

  {{-- SIDEBAR --}}
  <aside id="sidebar"
         class="sidebar-gradient sidebar-shadow text-white w-72
                fixed top-16 left-0 bottom-0 z-40
                -translate-x-full transition-transform duration-200 ease-out
                lg:translate-x-0">
    <div class="h-full flex flex-col">
      {{-- Nav --}}
      <nav class="px-3 pt-4 pb-2 space-y-1 overflow-y-auto flex-1">
        <a href="{{ route('admin.dashboard') }}"
           class="flex items-center gap-3 px-4 py-3 rounded-xl transition
                  {{ $isDash ? 'bg-white text-blue-900 font-semibold shadow-md' : 'text-white/90 hover:bg-white/10' }}">
          <svg class="icon {{ $isDash ? 'text-blue-900' : 'text-white/90' }}"
               viewBox="0 0 24 24" fill="currentColor">
            <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
          </svg>
          <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.data-admin.index') }}"
           class="flex items-center gap-3 px-4 py-3 rounded-xl transition
                  {{ $isAdmin ? 'bg-white text-blue-900 font-semibold shadow-md' : 'text-white/90 hover:bg-white/10' }}">
          <svg class="icon {{ $isAdmin ? 'text-blue-900' : 'text-white/90' }}"
               viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
          </svg>
          <span>Data Akun</span>
        </a>
      </nav>

      {{-- LOGOUT di bagian bawah --}}
      <form action="{{ route('logout') }}" method="POST" class="px-4 pb-4">
        @csrf
        <button type="submit"
                class="w-full text-left flex items-center gap-2 text-white/90 hover:text-white hover:underline">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
            <path d="M15.75 3.75H9A2.25 2.25 0 006.75 6v12A2.25 2.25 0 009 20.25h6.75v-1.5H9A.75.75 0 018.25 18V6A.75.75 0 019 5.25h6.75v-1.5z"/>
            <path d="M13.5 12l3-3v2.25H22v1.5h-5.5V15l-3-3z"/>
          </svg>
          <span>Log Out</span>
        </button>
      </form>
    </div>
  </aside>

  {{-- MAIN CONTENT --}}
  <main class="pt-16 lg:ml-72">
    <section class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto p-4 sm:p-6">
      @yield('content')
    </section>
  </main>

  {{-- SCRIPT SIDEBAR --}}
  <script>
    (function(){
      const sidebar  = document.getElementById('sidebar');
      const backdrop = document.getElementById('backdrop');
      const openBtn  = document.getElementById('btnOpenSidebar');

      const open = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop && backdrop.classList.remove('hidden');
        document.documentElement.classList.add('overflow-hidden');
      };
      const close = () => {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop && backdrop.classList.add('hidden');
        document.documentElement.classList.remove('overflow-hidden');
      };

      openBtn && openBtn.addEventListener('click', open);
      backdrop && backdrop.addEventListener('click', close);
      document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
      window.addEventListener('resize', () => { if (window.innerWidth >= 1024) close(); });
      document.querySelectorAll('#sidebar a').forEach(a => {
        a.addEventListener('click', () => { if (window.innerWidth < 1024) close(); });
      });
    })();
  </script>

</body>
</html>
