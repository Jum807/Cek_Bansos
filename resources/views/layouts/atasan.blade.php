<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title','Dashboard Atasan')</title>

  @php $hasManifest = file_exists(public_path('build/manifest.json')); @endphp
  @if($hasManifest)
    @vite(['resources/css/app.css','resources/js/app.js'])
  @else
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  @endif

  {{-- Font & global style --}}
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

  @livewireStyles
</head>
<body class="min-h-screen text-slate-800">

  {{-- TOPBAR --}}
  <header class="fixed inset-x-0 top-0 h-16 bg-white border-b border-slate-200 z-50">
    <div class="h-full max-w-[1280px] mx-auto px-4 flex items-center justify-between">

      {{-- Kiri: hamburger + logo + judul --}}
      <div class="flex items-center gap-3 min-w-0">
        {{-- HAMBURGER: HANYA DI LAYAR KECIL (lg:hidden) --}}
        <button id="btnOpenSidebarAtasan"
                type="button"
                class="-ml-1 inline-flex items-center justify-center h-10 w-10
                       rounded-md text-slate-700 hover:bg-slate-100
                       focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500
                       lg:hidden"
                aria-label="Buka menu">
          <svg xmlns="http://www.w3.org/2000/svg"
               class="w-6 h-6"
               viewBox="0 0 24 24"
               fill="none"
               stroke="currentColor"
               stroke-width="2"
               stroke-linecap="round"
               stroke-linejoin="round">
            <path d="M3 6h18M3 12h18M3 18h18"/>
          </svg>
        </button>

        <img src="{{ asset('images/logo.png') }}"
             alt="Logo Dinsos"
             class="w-9 h-9 rounded-full border object-contain" />

        <span class="font-semibold text-[#0F2C8C] tracking-wide truncate">
          DINAS SOSIAL PARE-PARE
        </span>
      </div>

      {{-- Kanan: Profil (avatar + nama) -> LINK ke Ganti Password --}}
      @php
        // helper ambil session dengan "dot path"
        $sessionGet = function(string $path, $default = null) {
          $segments = explode('.', $path);
          $cur = session()->all();
          foreach ($segments as $seg) {
            if (!is_array($cur) || !array_key_exists($seg, $cur)) return $default;
            $cur = $cur[$seg];
          }
          return $cur;
        };

        // ambil user dari guard
        $guards = array_keys(config('auth.guards', []));
        $u = null;
        foreach ($guards as $g) {
          $candidate = Auth::guard($g)->user();
          if ($candidate) { $u = $candidate; break; }
        }
        if (!$u) { $u = Auth::user(); }

        // tentukan display name
        $displayName = '';
        $emailForFallback = null;

        if ($u) {
          $emailForFallback = $u->email ?? null;

          $candidates = [
            $u->name ?? null, $u->full_name ?? null, $u->display_name ?? null,
            $u->nama ?? null, $u->nama_lengkap ?? null,
            $u->username ?? null, $u->user_name ?? null,
          ];

          $attrs = method_exists($u,'toArray') ? $u->toArray()
                 : (method_exists($u,'getAttributes') ? $u->getAttributes() : (array)$u);
          foreach ($attrs as $k => $v) {
            $key = strtolower((string)$k);
            if (preg_match('/name|nama|username/', $key)) {
              $candidates[] = is_scalar($v) ? (string)$v : '';
            }
          }

          foreach ($candidates as $v) {
            $v = is_string($v) ? trim($v) : '';
            if ($v !== '') { $displayName = $v; break; }
          }
        }

        // fallback dari session
        if ($displayName === '') {
          $sessionPaths = [
            'user.name','user.full_name','user.display_name','user.username','user.nama','user.nama_lengkap',
            'auth.name','auth.full_name','auth.display_name','auth.username','auth.nama','auth.nama_lengkap',
            'login.name','login.username','login.nama',
            'akun.name','akun.username','akun.nama',
            'name','full_name','display_name','username','nama','nama_lengkap',
          ];
          foreach ($sessionPaths as $p) {
            $val = $sessionGet($p);
            if (is_string($val) && trim($val) !== '') { $displayName = trim($val); break; }
          }

          if (!$emailForFallback) {
            $emailPaths = ['user.email','auth.email','login.email','akun.email','email'];
            foreach ($emailPaths as $p) {
              $val = $sessionGet($p);
              if (is_string($val) && trim($val) !== '') { $emailForFallback = trim($val); break; }
            }
          }
        }

        if ($displayName === '') {
          $prefix = (!empty($emailForFallback)) ? (strstr($emailForFallback,'@',true) ?: '') : '';
          $displayName = $prefix !== '' ? $prefix : 'Pengguna';
        }

        $initial = strtoupper(mb_substr($displayName, 0, 1));
      @endphp

      <div class="ml-auto flex items-center gap-3 min-w-0 relative z-50">
        <a href="{{ route('atasan.profile.password.edit') }}"
           class="flex items-center gap-2 px-2 py-1 rounded-xl hover:bg-slate-100 focus:outline-none"
           title="Ganti Password">
          <div class="w-9 h-9 rounded-full bg-indigo-600 text-white grid place-items-center font-semibold">
            {{ $initial }}
          </div>
          <span class="font-medium text-slate-800 truncate max-w-[40vw]">
            {{ $displayName }}
          </span>
        </a>
      </div>
    </div>
  </header>

  {{-- SIDEBAR --}}
  @include('atasan.partials.sidebar')

  {{-- OVERLAY MOBILE --}}
  <div id="backdrop-atasan"
       class="fixed inset-0 bg-black/40 z-40 lg:hidden hidden"></div>

  {{-- SCRIPT drawer sidebar --}}
  <script>
    (function () {
      const aside    = document.getElementById('aside-atasan');
      const backdrop = document.getElementById('backdrop-atasan');
      const openBtn  = document.getElementById('btnOpenSidebarAtasan');

      if (!aside || !openBtn) return;

      const open = () => {
        aside.classList.remove('-translate-x-full');
        aside.classList.add('translate-x-0');
        if (backdrop) { backdrop.classList.remove('hidden'); }
        document.documentElement.classList.add('overflow-hidden');
      };

      const close = () => {
        aside.classList.add('-translate-x-full');
        aside.classList.remove('translate-x-0');
        if (backdrop) { backdrop.classList.add('hidden'); }
        document.documentElement.classList.remove('overflow-hidden');
      };

      openBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        open();
      });

      if (backdrop) {
        backdrop.addEventListener('click', close);
      }

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') close();
      });

      window.addEventListener('resize', function () {
        if (window.innerWidth >= 1024) close();
      });

      // Tutup sidebar ketika link di sidebar diklik (khusus layar kecil)
      document.querySelectorAll('#aside-atasan a').forEach(function (a) {
        a.addEventListener('click', function () {
          if (window.innerWidth < 1024) close();
        });
      });
    })();
  </script>

  {{-- KONTEN --}}
  <main class="pt-16 lg:ml-72">
    <div class="p-4 md:p-6">
      @yield('content')
    </div>
  </main>

  @livewireScripts
  @stack('scripts')
</body>
</html>
