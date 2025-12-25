<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informasi Penerima (Masyarakat)</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {.no-print{display:none!important} body{background:#fff!important}}
  </style>
</head>
<body class="bg-[#F3F4F6] text-slate-800">

  {{-- TOPBAR --}}
  <header class="w-full bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto h-14 px-4 flex items-center gap-3">
      <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="">
      <span class="text-[#112F91] font-semibold tracking-wide uppercase text-sm">
        DINAS SOSIAL PARE–PARE
      </span>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6">

    {{-- Back ke landing --}}
    <div class="mb-2">
      <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-[#112F91] font-semibold no-print">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M10.03 3.97a.75.75 0 010 1.06L5.06 10h15.19a.75.75 0 010 1.5H5.06l4.97 4.97a.75.75 0 11-1.06 1.06l-6.25-6.25a.75.75 0 010-1.06l6.25-6.25a.75.75 0 011.06 0z" clip-rule="evenodd"/>
        </svg>
        Back
      </a>
    </div>

    {{-- CARD --}}
    <div class="bg-white rounded-xl shadow-md border border-slate-200 overflow-hidden">
      <div class="bg-[#1E3A8A] text-white text-center font-semibold py-2">
        Informasi Penerima
      </div>

      @php
        $profil  = is_array($profil  ?? null) ? $profil  : [];
        $bantuan = is_array($bantuan ?? null) ? $bantuan : [];

        $nik       = $profil['nik']       ?? ($nik ?? '-');
        $nama      = $profil['nama']      ?? '-';
        $kelurahan = $profil['kelurahan'] ?? '-';
        $kecamatan = $profil['kecamatan'] ?? '-';

        $defaultLabels = ['Rastra','PBI','PKH','Atensi','Sembako','Yapi'];
        $items = [];
        foreach ($defaultLabels as $L) {
          $row = $bantuan[$L] ?? ['status'=>false,'periode'=>null];
          $items[] = [
            'label'   => $L,
            'status'  => (bool)($row['status'] ?? false),
            'periode' => $row['periode'] ?? null,
          ];
        }
      @endphp

      <div class="p-6 sm:p-8 text-sm leading-6">
        {{-- Profil --}}
        <div class="mb-5">
          <div><span class="inline-block w-32">NIK</span>: <span class="font-medium">{{ $nik }}</span></div>
          <div><span class="inline-block w-32">Nama Lengkap</span>: <span class="font-medium">{{ $nama }}</span></div>
          <div><span class="inline-block w-32">Kelurahan</span>: <span class="font-medium">{{ $kelurahan }}</span></div>
          @if(($kecamatan ?? '-') !== '-')
            <div><span class="inline-block w-32">Kecamatan</span>: <span class="font-medium">{{ $kecamatan }}</span></div>
          @endif
        </div>

        <h3 class="font-semibold mb-2">Daftar Bantuan Sosial</h3>

        {{-- Grid dua kolom --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-16 gap-y-5">
          @foreach($items as $it)
            <div>
              <div class="font-medium">{{ $it['label'] }}</div>
              <div>
                Status :
                @if($it['status'])
                  <span class="text-emerald-600 font-semibold">Ya</span>
                @else
                  <span class="text-rose-600 font-semibold">Tidak</span>
                @endif
              </div>
              <div>Periode : <span class="font-medium">{{ $it['periode'] ? strtoupper($it['periode']) : '-' }}</span></div>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    {{-- (bagian aksi & riwayat dihapus sesuai permintaan) --}}
  </main>
</body>
</html>
