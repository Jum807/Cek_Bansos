@extends('layouts.atasan')
@section('title','Data Penerima')

@section('content')
  <div class="max-w-[1200px] 2xl:max-w-[1440px] mx-auto px-6 py-6">

    <div class="flex items-center justify-end mb-4">
      <a href="{{ route('atasan.penerima.cetak', request()->except('page')) }}"
         class="inline-flex items-center px-4 py-2 rounded-xl bg-rose-500 text-white hover:bg-rose-600">
        Cetak PDF
      </a>
    </div>

    {{-- FILTER (AUTO) --}}
    <form id="atasanFilterForm"
          method="get"
          action="{{ route('atasan.penerima.index') }}"
          class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">

      <div class="md:col-span-3">
        <label class="block text-sm text-gray-600 mb-1">Tahun</label>
        <select id="atasanTahun" name="tahun"
                class="w-full h-11 border rounded-xl px-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
          <option value="0" @selected(($tahun ?? 0) == 0)>Semua</option>
          @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
            <option value="{{ $y }}" @selected(($tahun ?? 0) == $y)>{{ $y }}</option>
          @endfor
        </select>
      </div>

      <div class="md:col-span-4">
        <label class="block text-sm text-gray-600 mb-1">Bulan</label>
        <select id="atasanBulan" name="bulan"
                class="w-full h-11 border rounded-xl px-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
          <option value="0" @selected(($bulan ?? 0) == 0)>Semua</option>
          @for($b=1; $b<=12; $b++)
            <option value="{{ $b }}" @selected(($bulan ?? 0) == $b)>{{ \Carbon\Carbon::create()->month($b)->isoFormat('MMMM') }}</option>
          @endfor
        </select>
      </div>

      <div class="md:col-span-5">
        <label class="block text-sm text-gray-600 mb-1">NIK</label>
        <input id="atasanNik" name="nik" value="{{ $nik ?? '' }}" placeholder="Cari NIK…"
               class="w-full h-11 border rounded-xl px-3 focus:outline-none focus:ring-2 focus:ring-blue-400"
               inputmode="numeric" maxlength="18" autocomplete="off">
      </div>

      {{-- Tombol submit fallback (disembunyikan). Tidak ada tombol Terapkan/Reset di UI --}}
      <button id="atasanSubmitBtn" type="submit" class="hidden">Terapkan</button>

      <noscript>
        <div class="md:col-span-12 flex gap-3">
          <button class="px-5 h-11 bg-blue-600 text-white rounded-xl hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
            Terapkan
          </button>
          <a href="{{ route('atasan.penerima.index') }}"
             class="px-5 h-11 inline-flex items-center border rounded-xl bg-gray-50 hover:bg-gray-100">
            Reset
          </a>
        </div>
      </noscript>
    </form>

    {{-- TABEL --}}
    <div class="mt-5 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50">
            <tr class="text-left text-gray-700">
              <th class="px-5 py-3 font-semibold">NIK</th>
              <th class="px-5 py-3 font-semibold">Nama Lengkap</th>
              <th class="px-5 py-3 font-semibold">Kecamatan</th>
              <th class="px-5 py-3 font-semibold">Tanggal</th>
              <th class="px-5 py-3 font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            @php
              $toText = function ($v) {
                  if ($v === null) return '-';
                  if (is_scalar($v)) return (string)$v;
                  if (is_array($v)) {
                      $flat=[]; $stack=[$v];
                      while ($stack) { $cur=array_pop($stack);
                        foreach ($cur as $x) { if (is_array($x)) $stack[]=$x; elseif ($x!==null && $x!=='') $flat[]=(string)$x; }
                      }
                      return $flat ? implode(', ', $flat) : '-';
                  }
                  return (string)$v;
              };
            @endphp

            @forelse(($items ?? []) as $r)
              @php
                $nikRaw        = $toText($r['nik'] ?? null);
                $namaSafe      = $toText($r['nama'] ?? null);
                $kecamatanSafe = $toText($r['kecamatan'] ?? null);
                $tanggalSafe   = $toText($r['tanggal'] ?? ($r['_tanggal_fmt'] ?? null));
                $nikParam      = preg_replace('/\D+/', '', (string)$nikRaw);
                $canDetail     = $nikParam && preg_match('/^\d{8,32}$/', $nikParam);
              @endphp

              <tr class="hover:bg-gray-50/60">
                <td class="px-5 py-3 font-mono">{{ $nikRaw }}</td>
                <td class="px-5 py-3">{{ $namaSafe }}</td>
                <td class="px-5 py-3">{{ $kecamatanSafe }}</td>
                <td class="px-5 py-3">{{ $tanggalSafe }}</td>
                <td class="px-5 py-3">
                  @if($canDetail)
                    <a href="{{ route('atasan.penerima.show', $nikParam) }}"
                       class="inline-flex items-center px-3 py-1.5 rounded-md bg-blue-600 text-white hover:bg-blue-700">
                      Detail
                    </a>
                  @else
                    <span class="text-gray-400 italic">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">Tidak ada data</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Pagination (tidak double lagi) --}}
      @if(isset($items) && $items instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="px-5 py-4 border-t">
          {{ $items->withQueryString()->links('pagination::tailwind') }}
        </div>
      @endif
    </div>
  </div>

  {{-- AUTO SUBMIT SCRIPT --}}
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form  = document.getElementById('atasanFilterForm');
      const tahun = document.getElementById('atasanTahun');
      const bulan = document.getElementById('atasanBulan');
      const nik   = document.getElementById('atasanNik');
      const btn   = document.getElementById('atasanSubmitBtn');

      if (!form) return;

      const submitClean = () => {
        // Jika NIK kosong, jangan kirim parameter nik= (biar kembali normal)
        if (nik && nik.value.trim() === '') {
          nik.disabled = true;
          if (btn) btn.click();
          else form.submit();
          return;
        }
        if (nik) nik.disabled = false;

        if (btn) btn.click();
        else form.submit();
      };

      // Tahun & Bulan: langsung submit
      if (tahun) tahun.addEventListener('change', submitClean);
      if (bulan) bulan.addEventListener('change', submitClean);

      // NIK: debounce supaya tidak submit tiap karakter
      let t = null;
      if (nik) {
        nik.addEventListener('input', () => {
          clearTimeout(t);
          t = setTimeout(submitClean, 350);
        });
        nik.addEventListener('focus', () => { nik.disabled = false; });
      }
    });
  </script>
@endsection
