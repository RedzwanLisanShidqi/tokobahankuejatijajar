<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Bahan Kue Jati Jajar')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-jatijajar.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#FFFBF1] font-sans antialiased text-gray-800" x-data="{ sidebarOpen: false, logoutModalOpen: false }">
    <div class="flex h-screen overflow-hidden">
        @include('components.sidebar')

        <div class="flex flex-col flex-1 h-full overflow-y-auto">
            @include('components.header')

            <main class="px-6 md:px-10 py-7 flex-1">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Modal Konfirmasi Keluar Aplikasi (Persis Mockup Logout_SuperAdmin.jpg) -->
    <div x-show="logoutModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 60; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div @click.away="logoutModalOpen = false"
                 style="background-color: #FBD2D2; width: 100%; max-width: 470px; border-radius: 26px; padding: 38px 32px; text-align: center; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.22);">
                <p style="color: #B81414; font-weight: 800; font-size: 19px; margin: 0 0 28px 0; line-height: 1.4;">
                    Apakah anda yakin untuk<br>
                    keluar aplikasi?
                </p>
                <form action="{{ route('logout') }}" method="POST" style="display: flex; justify-content: center; align-items: center; gap: 14px; margin: 0;">
                    @csrf
                    <button type="button" @click="logoutModalOpen = false"
                        style="background-color: #FFFFFF; color: #B81414; border: 2px solid #B81414; padding: 8px 34px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                        BATAL
                    </button>
                    <button type="submit"
                        style="background-color: #B81414; color: #FFFFFF; border: none; padding: 10px 44px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                        YA
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('components.chatbot')
</body>
</html>
