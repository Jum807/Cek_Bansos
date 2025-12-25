<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  @php
    // Helper aman: ubah nilai apa pun (termasuk array) jadi string
    if (!function_exists('toTextSafe')) {
        function toTextSafe($v): string {
            if ($v === null) return '—';
            if (is_scalar($v)) return (string)$v;
            if (is_array($v)) {
                $flat=[]; $stack=[$v];
                while ($stack) {
                    $cur=array_pop($stack);
                    foreach ($cur as $val) {
                        if (is_array($val)) { $stack[]=$val; }
                        elseif ($val!==null && $val!=='') { $flat[]=(string)$val; }
                    }
                }
                return $flat ? implode(', ', $flat) : '—';
            }
            return (string)$v;
        }
    }
    // Judul halaman dari @section('title') dengan fallback
    $pageTitle = toTextSafe(trim($__env->yieldContent('title', 'Atasan')));
  @endphp

  <title>{{ $pageTitle }} | Dinas Sosial Pare-Pare</title>

  {{-- Tailwind CDN (cukup untuk UI modul atasan) --}}
  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    :root { color-scheme: light; }
    body { background-color:#F4F5F7; }
  </style>
</head>
<body class="min-h-screen text-gray-800">

  {{-- Flash message aman --}}
  @php
      $flashSuccess = toTextSafe(session('success') ?? null);
      $flashError   = toTextSafe(session('error') ?? null);
  @endphp
  @if($flashSuccess && $flashSuccess !== '—')
    <div class="mx-6 mt-4 px-4 py-3 bg-green-50 text-green-700 rounded-lg border border-green-200">
      {{ $flashSuccess }}
    </div>
  @endif
  @if($flashError && $flashError !== '—')
    <div class="mx-6 mt-4 px-4 py-3 bg-rose-50 text-rose-700 rounded-lg border border-rose-200">
      {{ $flashError }}
    </div>
  @endif

  {{-- Error validasi (kalau ada) --}}
  @if(!empty($errors) && $errors->any())
    <div class="mx-6 mt-4 px-4 py-3 bg-amber-50 text-amber-800 rounded-lg border border-amber-200">
      <ul class="list-disc list-inside text-sm">
        @foreach($errors->all() as $msg)
          <li>{{ $msg }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Konten modul atasan (view akan include sidebar & topbar sendiri) --}}
  @yield('content')

</body>
</html>
