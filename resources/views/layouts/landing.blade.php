<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title','Portal Bansos — Dinas Sosial Pare-Pare')</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .hero-grad { background: linear-gradient(180deg, #1D4ED8 0%, #0F172A 100%); }
  </style>
</head>
<body class="min-h-screen bg-gray-50 text-gray-800">

  {{-- Topbar --}}
  <header class="sticky top-0 z-20 bg-white border-b">
    <div class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto h-16 px-4 sm:px-6 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <img src="/logo.png" alt="logo" class="w-9 h-9 rounded-full object-contain">
        <div class="font-semibold tracking-wide text-[#1E3A8A] uppercase">
          Dinas Sosial Pare-Pare
        </div>
      </div>
      <div class="flex items-center gap-3">
        <a href="{{ route('login') }}"
           class="inline-flex items-center px-4 h-10 rounded-full bg-emerald-600 text-white hover:bg-emerald-700">
          Masuk
        </a>
      </div>
    </div>
  </header>

  {{-- Konten --}}
  <main>
    @yield('content')
  </main>

  {{-- Footer --}}
  <footer class="mt-10 py-6 text-center text-xs text-gray-500">
    © {{ date('Y') }} Dinas Sosial Pare-Pare. All rights reserved.
  </footer>
</body>
</html>
