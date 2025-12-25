<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | Dinas Sosial Pare-Pare</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F4F5F7] flex items-center justify-center min-h-screen">

  <!-- CARD LOGIN -->
  <div class="w-full max-w-[640px] h-[400px] bg-white shadow-2xl rounded-[24px] flex overflow-hidden">

    <!-- BAGIAN BIRU -->
    <div class="w-[40%] bg-gradient-to-b from-[#0A2E91] to-[#1A4AB2] flex flex-col items-center rounded-l-[24px] overflow-hidden relative">

      <!-- Logo (Sedikit lebih ke bawah) -->
      <div class="mt-10 mb-2">
        <img src="{{ asset('images/logo.png') }}" alt="Logo"
             class="w-[110px] drop-shadow-lg" />
      </div>

      <!-- Teks Tengah (seimbang di antara logo dan patung) -->
      <div class="flex-1 flex items-center justify-center">
        <h1 class="text-white text-[17px] font-extrabold leading-tight text-center">
          DINAS SOSIAL<br />PARE-PARE
        </h1>
      </div>

      <!-- Patung -->
      <div class="w-full flex justify-center items-end mt-auto">
        <img src="{{ asset('images/patung.png') }}" alt="Patung Habibie Ainun"
             class="w-full object-cover -mb-1 drop-shadow-xl" />
      </div>
    </div>

    <!-- BAGIAN FORM LOGIN -->
    <div class="flex-1 bg-[#F7F8FA] flex flex-col justify-center px-8 rounded-r-[24px]">
      <div class="text-center mb-4">
        <h2 class="text-xl font-extrabold text-[#112F91]">Selamat Datang</h2>
        <p class="text-gray-500 text-xs mt-1">
          Silakan masukkan <span class="font-semibold">username</span> dan <span class="font-semibold">password</span>
        </p>
      </div>

      @if(session('error'))
        <div class="bg-red-100 text-red-700 text-xs p-2 rounded-md mb-3 text-center">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('login.process') }}" method="POST" class="space-y-3">
        @csrf

        <!-- Username -->
        <div>
          <label for="username" class="block text-gray-700 text-xs font-medium mb-1">Username</label>
          <div class="relative">
            <input type="text" name="username" id="username" placeholder="Masukkan username"
              class="w-full border border-gray-300 rounded-full px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-500 focus:outline-none placeholder-gray-400 bg-white shadow-sm text-sm" />
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-4 w-4 text-gray-400 absolute right-4 top-2.5 pointer-events-none"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M5.121 17.804A13.937 13.937 0 0112 15
                       c2.26 0 4.37.505 6.121 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
          </div>
        </div>

        <!-- Password -->
        <div>
          <label for="password" class="block text-gray-700 text-xs font-medium mb-1">Password</label>
          <div class="relative">
            <input
              type="password"
              name="password"
              id="password"
              placeholder="Masukkan password"
              class="w-full border border-gray-300 rounded-full px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-500 focus:outline-none placeholder-gray-400 bg-white shadow-sm text-sm"
            />
            <!-- Tombol ikon mata -->
            <button
              type="button"
              id="togglePassword"
              class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600 focus:outline-none"
            >
              <!-- Icon eye (lihat) -->
              <svg id="iconEye" xmlns="http://www.w3.org/2000/svg"
                   class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7
                         -1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                <circle cx="12" cy="12" r="3" stroke-width="1.8" stroke="currentColor" />
              </svg>
              <!-- Icon eye-off (tidak lihat) -->
              <svg id="iconEyeOff" xmlns="http://www.w3.org/2000/svg"
                   class="h-4 w-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M3 3l18 18M10.477 10.489A3 3 0 0113.5 13.5M6.7 6.7C4.85 7.86 3.45 9.65 2.458 12
                         3.732 16.057 7.523 19 12 19c1.39 0 2.716-.253 3.94-.714M9.88 9.88L9.88 9.88
                         M14.12 14.12L14.12 14.12" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Tombol -->
        <div class="flex justify-center pt-1">
          <button type="submit"
                  class="bg-green-600 hover:bg-green-700 text-white px-10 py-2 rounded-full font-semibold text-sm transition duration-200 shadow-md">
            Masuk
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Script toggle show/hide password -->
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const passwordInput = document.getElementById('password');
      const togglePassword = document.getElementById('togglePassword');
      const iconEye = document.getElementById('iconEye');
      const iconEyeOff = document.getElementById('iconEyeOff');

      if (passwordInput && togglePassword && iconEye && iconEyeOff) {
        togglePassword.addEventListener('click', function () {
          const isHidden = passwordInput.type === 'password';

          // Ubah tipe input
          passwordInput.type = isHidden ? 'text' : 'password';

          // Ubah ikon
          iconEye.classList.toggle('hidden', !isHidden);
          iconEyeOff.classList.toggle('hidden', isHidden);
        });
      }
    });
  </script>

</body>
</html>
