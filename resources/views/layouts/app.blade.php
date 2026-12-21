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
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia(
                '(prefers-color-scheme: dark)').matches)) {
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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
    <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="bg-gray-100 dark:bg-zinc-950 text-gray-900 dark:text-zinc-100 antialiased min-h-screen transition-colors duration-200">

    <!-- Верхняя панель (Адаптивная) -->
    <header class="bg-white dark:bg-zinc-900 border-b border-gray-200 dark:border-zinc-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0 hover:opacity-90 transition">
                <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold">₽
                </div>
                <span class="font-bold text-lg sm:text-xl tracking-tight">LogMoney</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">

                <a href="{{ route('banks.index') }}"
                    class="px-2.5 py-1.5 sm:p-2 rounded-lg text-xs sm:text-sm font-medium transition whitespace-nowrap {{ request()->routeIs('banks.*') ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400' : 'bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700' }}">
                    <span>🏦</span>
                    <span class="hidden sm:inline ms-1">Банки</span>
                </a>
                
                <!-- Ссылка на регулярные платежи -->
                <a href="{{ route('recurring.index') }}"
                    class="px-2.5 py-1.5 sm:p-2 rounded-lg text-xs sm:text-sm font-medium transition whitespace-nowrap {{ request()->routeIs('recurring.*') ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400' : 'bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700' }}">
                    <span>↻</span>
                    <span class="hidden sm:inline ms-1">Подписки</span>
                </a>

                <!-- Переключатель темы -->
                <button onclick="toggleTheme()"
                    class="px-2.5 py-1.5 sm:p-2 rounded-lg bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 text-xs sm:text-sm font-medium transition whitespace-nowrap">
                    <span class="dark:hidden">Тёмная<span class="hidden sm:inline"> тема</span></span>
                    <span class="hidden dark:inline">Светлая<span class="hidden sm:inline"> тема</span></span>
                </button>

                <!-- Ссылка на настройки -->
                <a href="{{ route('settings.index') }}"
                    class="px-2.5 py-1.5 sm:p-2 rounded-lg text-xs sm:text-sm font-medium transition whitespace-nowrap {{ request()->routeIs('settings.*') ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400' : 'bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700' }}">
                    <span class="sm:hidden">⚙</span>
                    <span class="hidden sm:inline">Настройки</span>
                </a>

                <span class="hidden md:inline text-sm text-gray-500 dark:text-zinc-400 truncate max-w-[150px]">
                    {{ Auth::user()->name }}
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="text-xs sm:text-sm text-red-600 dark:text-red-400 hover:underline px-1">
                        Выйти
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Контент -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-5 sm:py-8">
        @if (session('success'))
            <div
                class="mb-5 sm:mb-6 p-3.5 sm:p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mb-5 sm:mb-6 p-3.5 sm:p-4 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-xs sm:text-sm">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</body>

</html>
