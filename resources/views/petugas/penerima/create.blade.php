@extends('layouts.app_petugas')
@section('title','Tambah Penerima')

@php
  // Peta kecamatan → kelurahan (Parepare)
  $mapKecKel = [
    'Bacukiki' => [
      'Galung Maloang','Lemoe','Lompoe','Watang Bacukiki',
    ],
    'Bacukiki Barat' => [
      'Bumi Harapan','Cappa Galung','Kampung Baru','Lumpue','Sumpang Minangae','Tiro Sompe',
    ],
    'Soreang' => [
      'Bukit Harapan','Bukit Indah','Kampung Pisang','Lakessi','Ujung Baru','Ujung Lare','Watang Soreang',
    ],
    'Ujung' => [
      'Labukkang','Lapadde','Mallusetasi','Ujung Bulu','Ujung Sabbang',
    ],
  ];

  // Sumber data dari controller (jika ada) tetap dipakai; kalau tidak ada, fallback ke peta di atas
  $kecamatanList = array_values(array_unique(array_merge(
    array_keys($mapKecKel),
    (array)($kecamatanList ?? [])
  )));

  // Kelurahan default untuk render awal:
  $oldKec = old('kecamatan');
  $kelurahanList = ($kelurahanList ?? []);
  if (empty($kelurahanList)) {
      $kelurahanList = $oldKec && isset($mapKecKel[$oldKec]) ? $mapKecKel[$oldKec] : [];
  }

  // Jenis bantuan (tetap dari controller; fallback kosong)
  $jenis = is_array($jenis ?? null) ? $jenis : [];
@endphp

@section('content')
  <div class="max-w-3xl mx-auto">
    {{-- Kartu --}}
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
      {{-- Header biru --}}
      <div class="bg-[#2E5CB8] text-white text-center font-semibold py-3">
        Tambah Penerima
      </div>

      <form method="POST" action="{{ route('petugas.penerima.store') }}" class="p-6 space-y-4" novalidate>
        @csrf

        {{-- Baris 1: NIK & Nama --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">NIK <span class="text-red-500">*</span></label>
            <input name="nik" value="{{ old('nik') }}" required
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('nik') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
            <input name="nama" value="{{ old('nama') }}" required
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('nama') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- Baris 2: Kecamatan & Kelurahan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Kecamatan <span class="text-red-500">*</span></label>
            <select id="kecamatan" name="kecamatan" required
                    class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
              <option value="" disabled {{ old('kecamatan') ? '' : 'selected' }}>-- Pilih Kecamatan --</option>
              @foreach($kecamatanList as $kec)
                @php $kecStr = (string)$kec; @endphp
                <option value="{{ $kecStr }}" {{ old('kecamatan')===$kecStr ? 'selected' : '' }}>{{ $kecStr }}</option>
              @endforeach
            </select>
            @error('kecamatan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="block text-sm text-gray-700 mb-1">Kelurahan <span class="text-red-500">*</span></label>
            <select id="kelurahan" name="kelurahan" required
                    class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
              <option value="" disabled {{ old('kelurahan') ? '' : 'selected' }}>-- Pilih Kelurahan --</option>
              @foreach($kelurahanList as $kel)
                @php $kelStr = (string)$kel; @endphp
                <option value="{{ $kelStr }}" {{ old('kelurahan')===$kelStr ? 'selected' : '' }}>{{ $kelStr }}</option>
              @endforeach
            </select>
            @error('kelurahan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- Baris 3: RT/RW + Alamat --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">RT/RW</label>
            <input name="rtrw" value="{{ old('rtrw') }}"
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200"
                   placeholder="001/002">
            @error('rtrw') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Alamat lengkap</label>
            <input name="alamat" value="{{ old('alamat') }}"
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('alamat') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- Baris 4: Jenis Bantuan (multi-pilih) --}}
        <div>
          <label class="block text-sm text-gray-700 mb-1">Jenis Bantuan <span class="text-red-500">*</span></label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-2 gap-x-6">
            @forelse($jenis as $j)
              @php $jStr = (string)$j; @endphp
              <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="jenis_bantuan[]"
                       value="{{ $jStr }}"
                       @checked(in_array($jStr, (array)old('jenis_bantuan', []), true))
                       class="rounded border-gray-300">
                <span>{{ $jStr }}</span>
              </label>
            @empty
              <p class="text-sm text-gray-500">Belum ada jenis bantuan. Tambahkan dulu di menu <b>Jenis Bantuan</b>.</p>
            @endforelse
          </div>
          @error('jenis_bantuan') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Baris 5: Tanggal --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Tanggal</label>
            <input type="date" name="tanggal" value="{{ old('tanggal') }}"
                   class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
            @error('tanggal') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- Action --}}
        <div class="pt-2 flex items-center justify-end gap-2">
          <a href="{{ route('petugas.penerima.index') }}"
             class="px-4 py-2 rounded-md bg-[#e74c3c] text-white hover:brightness-95">Batalkan</a>
          <button class="px-4 py-2 rounded-md bg-[#2E5CB8] text-white hover:brightness-95">Tambahkan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Dependent dropdown (ringan & aman) --}}
  <script>
    (function(){
      const map = @json($mapKecKel);
      const selKec = document.getElementById('kecamatan');
      const selKel = document.getElementById('kelurahan');
      const oldKel = @json(old('kelurahan'));

      function renderKelurahan(list) {
        // reset opsi
        selKel.innerHTML = '';
        const opt0 = document.createElement('option');
        opt0.value = '';
        opt0.textContent = '-- Pilih Kelurahan --';
        opt0.disabled = true;
        if (!oldKel) opt0.selected = true;
        selKel.appendChild(opt0);

        (list || []).forEach(function(nama){
          const opt = document.createElement('option');
          opt.value = nama;
          opt.textContent = nama;
          if (oldKel && oldKel === nama) opt.selected = true;
          selKel.appendChild(opt);
        });
      }

      // on change kecamatan
      selKec && selKec.addEventListener('change', function(){
        const k = this.value;
        renderKelurahan(map[k] || []);
      });

      // jika sudah ada pilihan kecamatan (old value), pastikan kelurahan sinkron saat load
      if (selKec && selKec.value && (!selKel.value || !Array.from(selKel.options).some(o => o.value === selKel.value))) {
        renderKelurahan(map[selKec.value] || []);
      }
    })();
  </script>
@endsection
