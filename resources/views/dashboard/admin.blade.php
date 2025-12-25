@extends('layouts.app')
@section('title','Dashboard')

@section('content')
  <div class="grid grid-cols-1 gap-4 sm:gap-6">
    <div class="bg-white rounded-xl shadow-md p-5 sm:p-6 flex items-center justify-between">
      <div>
        <h2 class="text-[#0A2E91] font-extrabold text-base sm:text-xl leading-snug">
          Data Akun<br class="hidden sm:block"> Atasan
        </h2>
      </div>

      <div class="min-w-[4.5rem] sm:min-w-[7rem] h-10 sm:h-12 px-3 rounded-xl bg-gray-100
                  flex items-center justify-center gap-2 text-[#0A2E91] font-semibold text-lg sm:text-xl">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
          <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
        </svg>
        <span>{{ $totalAtasan ?? 0 }}</span>
      </div>
    </div>
  </div>
@endsection
