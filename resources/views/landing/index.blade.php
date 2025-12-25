@php
  $showResult = !empty($nik);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PortalBansos Pare-Pare</title>
  <meta name="description" content="PortalBansos Kota Pare-Pare — cek status penerima bantuan sosial dengan NIK.">
  <link rel="icon" href="{{ asset('images/logo.png') }}">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root { --topbar-h: 64px; }

    .hero-full { min-height: calc(100vh - var(--topbar-h)); }
    .hero-overlay::before{
      content:"";position:absolute;inset:0;z-index:1;
      background:linear-gradient(180deg,rgba(17,47,145,.85) 0%,rgba(17,47,145,.55) 45%,rgba(17,47,145,.82) 100%);
    }
    .glass { background: rgba(255,255,255,.78); backdrop-filter: saturate(160%) blur(8px); }

    .accord{overflow:hidden;max-height:0;opacity:0;transform:translateY(-6px);
      transition:max-height .45s ease,opacity .25s ease,transform .25s ease}
    .accord.open{max-height:1600px;opacity:1;transform:translateY(0)}

    .badge{display:inline-flex;align-items:center;height:1.5rem;padding:0 .5rem;border-radius:9999px;font-size:.75rem;font-weight:600}

    input::-webkit-search-decoration,
    input::-webkit-search-cancel-button,
    input::-webkit-search-results-button,
    input::-webkit-search-results-decoration{display:none}
    input::-ms-clear,input::-ms-reveal{display:none;width:0;height:0}
  </style>
</head>
<body class="bg-slate-50 text-slate-800">

  {{-- NAVBAR --}}
  <header class="fixed inset-x-0 top-0 z-40 h-[var(--topbar-h)] bg-white/90 backdrop-blur border-b">
    <div class="max-w-6xl mx-auto h-full px-3 sm:px-4 md:px-6 flex items-center justify-between">
      <a href="{{ route('landing') }}" class="flex items-center gap-2 sm:gap-3">
        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-9 h-9 object-contain">
        <span class="text-[#112F91] font-bold tracking-wide uppercase text-[12px] sm:text-sm md:text-base">
          DINAS SOSIAL PARE–PARE
        </span>
      </a>
      <a href="{{ route('login') }}"
         class="inline-flex items-center rounded-full bg-emerald-600 hover:bg-emerald-700 text-white px-4 h-9 sm:h-10 text-xs sm:text-sm font-semibold shadow-sm">
        Masuk
      </a>
    </div>
  </header>

  <main class="pt-[var(--topbar-h)]">
    {{-- HERO --}}
    <section class="relative hero-overlay hero-full">
      <img src="{{ asset('images/monumen.png') }}" alt="Monumen"
           class="absolute inset-0 w-full h-full object-cover object-center">
      <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14 text-center">
        <h1 class="text-white text-3xl sm:text-4xl md:text-[44px] leading-tight font-extrabold drop-shadow-[0_2px_8px_rgba(0,0,0,.35)]">
          Selamat Datang di
          <br><span class="text-emerald-300">PortalBansos kota Parepare</span>
        </h1>
        <p class="mt-3 text-white/90 text-sm sm:text-base">
          Cek status penerima bantuan sosial menggunakan NIK Anda.
        </p>

        {{-- FORM PENCARIAN --}}
        <form action="{{ route('landing') }}" method="get" id="form-nik" class="mt-6">
          <div class="max-w-[760px] mx-auto relative">
            <label for="nik" class="sr-only">Masukkan NIK</label>
            <span class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-500">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                <path fill-rule="evenodd" d="M10 3.75a6.25 6.25 0 104.67 10.52l3.66 3.66a.75.75 0 101.06-1.06l-3.66-3.66A6.25 6.25 0 0010 3.75z" clip-rule="evenodd"/>
              </svg>
            </span>
            <input id="nik" name="nik" type="text" inputmode="numeric" autocomplete="off"
                   placeholder="Cek NIK Penerima Bansos"
                   class="w-full h-14 pl-12 pr-16 rounded-[9999px] glass shadow-xl ring-1 ring-white/60 focus:ring-2 focus:ring-emerald-300 outline-none
                          text-base text-slate-700 placeholder-slate-400"
                   value="{{ $nik ?? '' }}" minlength="16" maxlength="16" pattern="\d{16}">
            <button type="submit"
                    class="absolute right-2 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-emerald-600 hover:bg-emerald-700
                           flex items-center justify-center shadow-md active:scale-95" aria-label="Cari">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                <path fill-rule="evenodd" d="M10 3.75a6.25 6.25 0 104.67 10.52l3.66 3.66a.75.75 0 101.06-1.06l-3.66-3.66A6.25 6.25 0 0010 3.75z" clip-rule="evenodd"/>
              </svg>
            </button>
          </div>

          {{-- error dari server --}}
          @if(!empty($error))
            <div class="max-w-[760px] mx-auto mt-3">
              <div class="rounded-lg border border-rose-200 bg-rose-50 text-rose-700 px-3 py-2 text-sm text-left">
                {{ $error }}
              </div>
            </div>
          @endif
        </form>

        {{-- HASIL --}}
        <div id="result-accord" class="accord {{ ($showResult || !empty($error)) ? 'open' : '' }}">
          <div class="max-w-[980px] mx-auto mt-6 text-left">
            @if($showResult)
              @if(!empty($notRegistered))
                {{-- Jika tidak menerima bantuan --}}
                <div class="rounded-2xl border border-rose-200 bg-white/95 p-5 sm:p-6 shadow-lg text-center">
                  <div class="text-lg font-semibold text-rose-700">
                    NIK Anda tidak menerima bantuan sosial.
                  </div>
                </div>
              @elseif(!empty($profil) && !empty($bantuan))
                {{-- Jika menerima bantuan --}}
                <div class="rounded-2xl bg-white/95 backdrop-blur shadow-xl ring-1 ring-black/5 p-5 sm:p-6">
                  <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 font-bold">
                      {{ strtoupper(substr(($profil['nama'] ?? 'A'),0,1)) }}
                    </div>
                    <div class="min-w-0">
                      <div class="text-lg font-semibold text-slate-800 leading-tight">
                        {{ ($profil['nama'] ?? '-') !== '-' ? $profil['nama'] : 'Penerima' }}
                      </div>
                      <div class="text-xs text-slate-500">NIK: {{ $profil['nik'] }}</div>
                      <div class="mt-1 text-xs text-slate-600 truncate">
                        {{ $profil['kelurahan'] }} • {{ $profil['kecamatan'] }}
                      </div>
                    </div>
                  </div>

                  <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($bantuan as $nama => $it)
                      <div class="rounded-xl border p-3 hover:shadow-md transition">
                        <div class="text-xs text-slate-500">{{ $nama }}</div>
                        <div class="mt-1 text-sm">
                          Status:
                          @if(!empty($it['status']))
                            <span class="badge" style="background:#DCFCE7;color:#065F46;">Ya</span>
                          @else
                            <span class="badge" style="background:#FEE2E2;color:#991B1B;">Tidak</span>
                          @endif
                        </div>
                        <div class="text-xs mt-1 text-slate-500">Periode: {{ $it['periode'] ?? '-' }}</div>
                      </div>
                    @endforeach
                  </div>
                </div>
              @endif
            @endif
          </div>
        </div>
      </div>
    </section>

    {{-- FOOTER --}}
    <footer class="py-6 text-center text-xs text-slate-500">
      &copy; {{ date('Y') }} Dinas Sosial Pare-Pare. All rights reserved.
    </footer>
  </main>

  <script>
    (function(){
      const form   = document.getElementById('form-nik');
      const input  = document.getElementById('nik');
      const accord = document.getElementById('result-accord');

      const digits16 = s => (s || '').replace(/\D+/g,'').slice(0,16);

      form?.addEventListener('submit', (e) => {
        input.value = digits16(input.value);
        if (input.value.length !== 16) { e.preventDefault(); alert('NIK harus 16 digit.'); }
      });

      input?.addEventListener('input', (e) => {
        const v = digits16(e.target.value);
        if (v !== e.target.value) e.target.value = v;

        if (v.length === 0) {
          accord?.classList.remove('open');
          setTimeout(() => {
            const wrap = accord?.querySelector('.max-w-[980px]');
            if (wrap) wrap.innerHTML = '';
          }, 280);
          history.replaceState({}, '', "{{ route('landing') }}");
        } else {
          accord?.classList.add('open');
        }
      });

      if (!new URLSearchParams(location.search).has('nik')) {
        accord?.classList.remove('open');
      }
    })();
  </script>
</body>
</html>
