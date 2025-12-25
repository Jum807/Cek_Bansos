@extends('layouts.app_petugas')
@section('title','Jenis Bantuan')

@section('content')
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-base sm:text-lg font-bold text-[#112F91]">Jenis Bantuan</h2>
    <a href="{{ route('petugas.jenis.create') }}"
       class="px-4 py-2 rounded-md bg-[#2E5CB8] hover:bg-[#244da0] text-white text-sm">
      + Tambah Jenis
    </a>
  </div>

  @if (session('success'))
    <div class="mb-3 text-green-700 bg-green-50 border border-green-200 px-3 py-2 rounded">
      {{ session('success') }}
    </div>
  @endif
  @if (session('error'))
    <div class="mb-3 text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">
      {{ session('error') }}
    </div>
  @endif

  <div class="bg-white rounded-md shadow overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-gray-50">
        <tr class="text-left text-gray-700">
          <th class="px-4 py-3 font-semibold">No</th>
          <th class="px-4 py-3 font-semibold">Nama Jenis</th>
          <th class="px-4 py-3 font-semibold">Kategori</th>
          <th class="px-4 py-3 font-semibold">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse(($rows ?? []) as $i => $r)
          <tr class="border-t hover:bg-gray-50/60">
            <td class="px-4 py-3">{{ $i + 1 }}</td>
            <td class="px-4 py-3">{{ $r['nama'] ?? '-' }}</td>
            <td class="px-4 py-3">{{ ($r['kategori'] ?? '—') ?: '—' }}</td>
            <td class="px-4 py-3">
              <a href="{{ route('petugas.jenis.edit', $r['id']) }}"
                 class="text-blue-600 hover:underline mr-4">
                Edit
              </a>

              <form action="{{ route('petugas.jenis.destroy', $r['id']) }}"
                    method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                        onclick="return confirm('Hapus jenis &quot;{{ $r['nama'] ?? '' }}&quot;?')"
                        class="text-rose-600 hover:underline">
                  Hapus
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
              Belum ada data jenis bantuan
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
