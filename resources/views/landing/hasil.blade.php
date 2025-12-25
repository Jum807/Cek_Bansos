<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informasi penerima (Masyarakat)</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
    }
  </style>
</head>
<body class="bg-[#F3F4F6] text-slate-800">

  {{-- ====== TOPBAR ====== --}}
  <header class="w-full bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto h-14 px-4 flex items-center gap-3">
      <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="">
      <span class="text-[#112F91] font-semibold tracking-wide uppercase text-sm">
        DINAS SOSIAL PARE–PARE
      </span>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6">

    {{-- Back --}}
    <div class="mb-2">
      <a href="{{ url()->previous() }}" class="inline-flex items-center gap-2 text-[#112F91] font-semibold no-print">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M10.03 3.97a.75.75 0 010 1.06L5.06 10h15.19a.75.75 0 010 1.5H5.06l4.97 4.97a.75.75 0 11-1.06 1.06l-6.25-6.25a.75.75 0 010-1.06l6.25-6.25a.75.75 0 011.06 0z" clip-rule="evenodd"/>
        </svg>
        Back
      </a>
    </div>

    {{-- ====== CARD ====== --}}
    <div class="bg-white rounded-xl shadow-md border border-slate-200 overflow-hidden">
      {{-- Title bar biru --}}
      <div class="bg-[#1E3A8A] text-white text-center font-semibold py-2">
        Informasi Penerima
      </div>

      {{-- Body --}}
      <div class="p-6 sm:p-8">
        {{-- Profil ringkas --}}
        @php
          // Bentukkan nilai aman
          $profil = $profil ?? [
            'nik'       => $nik ?? '-',
            'nama'      => $nama ?? ($row['nama'] ?? '-'),
            'kelurahan' => $kelurahan ?? ($row['kelurahan'] ?? ($row['alamat']['kelurahan'] ?? '-')),
          ];

          // Normalisasi array bantuan => setiap item: ['label'=>..., 'status'=>bool|'Ya'|'Tidak', 'periode'=>string|null]
          $raw = $bantuan ?? ($bansos ?? []);
          $labelsDefault = ['Rastra','PBI','PKH','Atensi','Sembako','Yapi'];
          $items = [];

          $pushItem = function($label, $entry) use (&$items) {
            $st = $entry['status'] ?? $entry['aktif'] ?? $entry['value'] ?? null;
            // konversi status jadi true/false
            if (is_string($st)) {
              $l = strtolower(trim($st));
              $st = in_array($l, ['ya','aktif','1','true','yes'], true);
            } else {
              $st = (bool)$st;
            }
            $periode = $entry['periode'] ?? $entry['periode_bulan'] ?? $entry['bulan'] ?? null;
            if (is_array($periode)) {
              $m = $periode['bulan'] ?? $periode['m'] ?? null;
              $y = $periode['tahun'] ?? $periode['y'] ?? null;
              $periode = ($m && $y) ? strtoupper(\Carbon\Carbon::create()->month((int)$m)->isoFormat('MMM')) . ' ' . $y : null;
            }
            $items[] = ['label'=>$label, 'status'=>$st, 'periode'=>$periode];
          };

          if (\Illuminate\Support\Arr::isAssoc($raw)) {
            foreach ($labelsDefault as $L) {
              if (array_key_exists($L, $raw)) $pushItem($L, is_array($raw[$L]) ? $raw[$L] : ['status'=>$raw[$L]]);
            }
            // sisanya
            foreach ($raw as $k=>$v) {
              if (!in_array($k, $labelsDefault, true)) $pushItem($k, is_array($v)?$v:['status'=>$v]);
            }
          } elseif (is_iterable($raw)) {
            foreach ($raw as $it) {
              $pushItem($it['label'] ?? ($it['nama'] ?? 'Bantuan'), $it);
            }
          }

          // fallback: pastikan urutan default tetap muncul
          if (empty($items)) {
            foreach ($labelsDefault as $L) $items[] = ['label'=>$L,'status'=>false,'periode'=>null];
          }
        @endphp

        <div class="text-sm leading-6">
          <div class="mb-5">
            <div><span class="inline-block w-32">NIK</span>: <span class="font-medium">{{ $profil['nik'] ?? '-' }}</span></div>
            <div><span class="inline-block w-32">Nama Lengkap</span>: <span class="font-medium">{{ $profil['nama'] ?? '-' }}</span></div>
            <div><span class="inline-block w-32">Kelurahan</span>: <span class="font-medium">{{ $profil['kelurahan'] ?? '-' }}</span></div>
          </div>

          <h3 class="font-semibold mb-2">Daftar Bantuan Sosial</h3>

          {{-- grid 2 kolom seperti gambar --}}
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-16 gap-y-5">
            @foreach($items as $it)
              <div>
                <div class="font-medium">{{ $it['label'] }}</div>
                <div> Status :
                  @if($it['status'])
                    <span class="text-emerald-600 font-semibold">Ya</span>
                  @else
                    <span class="text-rose-600 font-semibold">Tidak</span>
                  @endif
                </div>
                <div> Priode : <span class="font-medium">{{ $it['periode'] ? strtoupper($it['periode']) : '-' }}</span></div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    {{-- Aksi --}}
    <div class="mt-4 flex items-center gap-3 no-print">
      <a href="{{ route('landing') }}" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200">Halaman Utama</a>
      <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-rose-500 text-white hover:bg-rose-600">Cetak</button>
    </div>
  </main>
</body>
</html>
