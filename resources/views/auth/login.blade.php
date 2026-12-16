<x-guest-layout>
    <h1 class="text-xl font-bold mb-6 text-center">Вход в аккаунт</h1>

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-600 dark:text-emerald-400">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('email')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <!-- Пароль -->
        <div>
            <label for="password" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Пароль</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('password')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <!-- Запомнить меня -->
        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-gray-300 dark:border-zinc-700 text-blue-600 dark:bg-zinc-800">
                <span class="ms-2 text-xs text-gray-600 dark:text-zinc-400">Запомнить меня</span>
            </label>
        </div>

        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
            Войти
        </button>

        <div class="pt-4 border-t border-gray-100 dark:border-zinc-800 text-center">
            <span class="text-xs text-gray-500 dark:text-zinc-400">Нет аккаунта?</span>
            <a href="{{ route('register') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline ms-1">
                Зарегистрироваться
            </a>
        </div>
    </form>
</x-guest-layout>
