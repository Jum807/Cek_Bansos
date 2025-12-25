@php
  $menus = [
    ['label' => 'Dashboard',           'route' => 'atasan.dashboard',      'icon' => 'grid'],
    ['label' => 'Data Penerima',       'route' => 'atasan.penerima.index', 'icon' => 'users'],
    ['label' => 'Kelola Akun Petugas', 'route' => 'atasan.petugas.index',  'icon' => 'hex'],
  ];

  if (!function_exists('iconSvgAtasan')) {
      function iconSvgAtasan($name, $cls = 'w-5 h-5'){
          return match($name){
            'grid'  => '<svg xmlns="http://www.w3.org/2000/svg" class="'.$cls.'" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7H3z"/>
                        </svg>',
            'users' => '<svg xmlns="http://www.w3.org/2000/svg" class="'.$cls.'" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M12 12a4 4 0 10-4-4 4 4 0 004 4zm-7 9a7 7 0 1114 0z"/>
                        </svg>',
            'hex'   => '<svg xmlns="http://www.w3.org/2000/svg" class="'.$cls.'" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M12 2l9 4.5v10.5l-9 4.5-9-4.5V6.5z"/>
                        </svg>',
            default => '',
          };
      }
  }
@endphp

<aside id="aside-atasan"
       class="sidebar-gradient sidebar-shadow text-white w-72
              fixed top-16 left-0 bottom-0 z-50
              -translate-x-full transition-transform duration-200 ease-out
              lg:translate-x-0">

  <div class="h-full flex flex-col pt-3">
    {{-- NAV --}}
    <nav class="px-3 pt-1 space-y-2 flex-1 overflow-y-auto">
      @foreach($menus as $m)
        @php $active = request()->routeIs($m['route'].'*'); @endphp

        <a href="{{ route($m['route']) }}"
           class="group flex items-center gap-3 px-4 h-12 rounded-2xl
                  {{ $active
                      ? 'bg-[#E9F0FF] text-[#0A2E91] shadow-sm'
                      : 'text-white/90 hover:bg:white/10 hover:bg-white/10' }}"
           aria-current="{{ $active ? 'page' : 'false' }}">

          {!! iconSvgAtasan(
                $m['icon'],
                'w-5 h-5 '.(
                    $active
                      ? 'text-[#0A2E91]'
                      : 'text-white/90 group-hover:text-white'
                )
              ) !!}

          <span class="text-sm font-semibold truncate">{{ $m['label'] }}</span>
        </a>
      @endforeach
    </nav>

    {{-- LOG OUT --}}
    <div class="px-4 pb-4 border-t border-white/10">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="w-full text-left flex items-center gap-2 text-white/90 hover:text-white hover:underline">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M14 7l-5 5 5 5V7zM20 4h-6v2h4v12h-4v2h6z"/>
          </svg>
          <span>Log Out</span>
        </button>
      </form>
    </div>
  </div>
</aside>
