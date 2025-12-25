@extends('layouts.app')
@section('title','Data Akun')

@section('content')
<div class="px-4 sm:px-6 py-6">

  {{-- Flash message --}}
  @foreach (['success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
             'error'   => 'bg-rose-50 border-rose-200 text-rose-800'] as $k => $cls)
    @if(session($k))
      <div class="mb-4 px-4 py-3 rounded border {{ $cls }}">{{ session($k) }}</div>
    @endif
  @endforeach

  <div class="max-w-5xl">

    {{-- Header + tombol tambah --}}
    <div class="flex items-center justify-between mb-3">
      <h2 class="text-[#0A2E91] font-bold text-xl">Data Akun</h2>

      {{-- ⬇⬇⬇ admin.data-admin.create --}}
      <a href="{{ route('admin.data-admin.create') }}"
         class="inline-flex items-center gap-2 rounded px-3 py-1.5 text-sm bg-blue-600 hover:bg-blue-700 text-white shadow">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-width="2" d="M12 5v14m7-7H5"/>
        </svg>
        Add Customer
      </a>
    </div>

    {{-- Kartu + Tabel --}}
    <div class="rounded-xl shadow-md bg-white border border-slate-200">
      <div class="p-3 overflow-x-auto">
        <table class="min-w-[640px] w-full text-sm border border-slate-300">
          <thead class="bg-slate-50">
            <tr>
              <th class="border border-slate-300 px-3 py-2 text-left w-16">No</th>
              <th class="border border-slate-300 px-3 py-2 text-left">Username</th>
              <th class="border border-slate-300 px-3 py-2 text-left w-40">Jabatan</th>
              <th class="border border-slate-300 px-3 py-2 text-left w-32">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @php $list = $atasan ?? []; @endphp
            @forelse ($list as $username => $u)
              @php
                $uname = is_string($username) ? $username : ($u['username'] ?? '');
                $jab   = trim((string)($u['jabatan'] ?? '')) ?: 'atasan';
              @endphp
              <tr>
                <td class="border border-slate-300 px-3 py-1.5">{{ $loop->iteration }}</td>
                <td class="border border-slate-300 px-3 py-1.5">{{ $uname ?: '—' }}</td>
                <td class="border border-slate-300 px-3 py-1.5">{{ $jab }}</td>
                <td class="border border-slate-300 px-3 py-1.5">
                  {{-- Reset password --}}
                  {{-- ⬇⬇⬇ admin.data-admin.reset --}}
                  <form action="{{ route('admin.data-admin.reset', $uname) }}" method="post" class="inline">
                    @csrf
                    <button title="Reset Password"
                            class="inline-flex items-center justify-center w-7 h-7 rounded bg-yellow-100 hover:bg-yellow-200 text-yellow-700"
                            onclick="return confirm('Reset password akun {{ $uname }} ke default?')">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3a6 6 0 100 12 6 6 0 000-12zm-1 7h2v2h-2zM3 21l4-4"/>
                      </svg>
                    </button>
                  </form>

                  {{-- Hapus akun --}}
                  {{-- ⬇⬇⬇ admin.data-admin.destroy --}}
                  <form action="{{ route('admin.data-admin.destroy', $uname) }}" method="post" class="inline ml-1.5">
                    @csrf
                    <button title="Hapus Akun"
                            class="inline-flex items-center justify-center w-7 h-7 rounded bg-rose-100 hover:bg-rose-200 text-rose-700"
                            onclick="return confirm('Hapus akun {{ $uname }}?')">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M9 3h6l1 2h4v2H4V5h4l1-2zM6 9h12l-1 10a2 2 0 01-2 2H9a2 2 0 01-2-2L6 9z"/>
                      </svg>
                    </button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="border border-slate-300 px-3 py-4 text-center text-slate-500">
                  Belum ada akun atasan.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
@endsection
