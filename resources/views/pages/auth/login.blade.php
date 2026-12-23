<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Bahan Kue Jati Jajar</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-jatijajar.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.login-page {
            background-color: #FFFBF1;
            position: relative;
        }
        body.login-page::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image: url("{{ asset('images/background_logo.png') }}");
            background-size: 750px auto;
            background-repeat: repeat;
            background-position: center;
            z-index: -1;
            pointer-events: none;
        }
    </style>
</head>
<body class="login-page font-sans antialiased flex items-center justify-center min-h-screen p-4">

    <div class="w-full max-w-[400px] bg-[#FBFDFF] rounded-[28px] shadow-[0_12px_30px_rgba(12,84,108,0.12)] border-b-[10px] border-teal-900 px-8 py-10">
        <div class="flex flex-col items-center mb-8">
            <img src="{{ asset('images/logo-jatijajar.png') }}" alt="Toko Bahan Kue Jati Jajar" class="h-24 object-contain">
        </div>

        @if ($errors->any())
            <div class="mb-5 px-4 py-2.5 bg-red-100 border border-dashed border-red-700 text-red-700 text-xs font-semibold rounded-full text-center">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ url('/login') }}" method="POST" class="space-y-4">
            @csrf
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-teal-900/70 pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </span>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="Username" required autofocus
                    class="w-full bg-sky-100 text-teal-900 placeholder-teal-900/50 font-medium rounded-full pl-11 pr-4 py-3 text-sm focus:ring-2 focus:ring-teal-600 outline-none transition">
            </div>

            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-teal-900/70 pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </span>
                <input type="password" name="password" placeholder="Password" required
                    class="w-full bg-sky-100 text-teal-900 placeholder-teal-900/50 font-medium rounded-full pl-11 pr-4 py-3 text-sm focus:ring-2 focus:ring-teal-600 outline-none transition">
            </div>

            <div class="pt-2 flex flex-col items-center space-y-3">
                <button type="submit" class="w-44 bg-teal-900 text-white rounded-full py-2.5 text-sm font-bold tracking-wide hover:bg-teal-600 transition shadow-md cursor-pointer">
                    login
                </button>
                <button type="button" onclick="alert('Hubungi pemilik untuk mengatur ulang kata sandi.')" class="text-xs text-teal-900/70 hover:text-teal-900 hover:underline font-medium cursor-pointer">
                    Forgot Password?
                </button>
            </div>
        </form>
    </div>

</body>
</html>
