<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LogMoney</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#2563eb">

    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleTheme() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                html.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 dark:bg-zinc-950 text-gray-900 dark:text-zinc-100 antialiased min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 transition-colors duration-200">
    
    <!-- Кнопка смены темы в углу -->
    <div class="fixed top-4 right-4 sm:top-6 sm:right-6 z-20">
        <button onclick="toggleTheme()" class="px-3 py-2 sm:p-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition">
            <span class="dark:hidden">Тёмная тема</span>
            <span class="hidden dark:inline">Светлая тема</span>
        </button>
    </div>

    <!-- Логотип -->
    <div class="mt-10 sm:mt-0 mb-6 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-xl">₽</div>
        <span class="font-bold text-2xl tracking-tight">LogMoney</span>
    </div>

    <!-- Карточка формы -->
    <div class="w-full max-w-md bg-white dark:bg-zinc-900 p-6 sm:p-8 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-sm">
        {{ $slot }}
    </div>
</body>
</html>