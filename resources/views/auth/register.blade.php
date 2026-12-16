<x-guest-layout>
    <h1 class="text-xl font-bold mb-6 text-center">Регистрация</h1>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Имя -->
        <div>
            <label for="name" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Имя</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('name')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('email')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <!-- Пароль -->
        <div>
            <label for="password" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Пароль</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('password')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <!-- Подтверждение пароля -->
        <div>
            <label for="password_confirmation" class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Подтвердите пароль</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
            @error('password_confirmation')
                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
            Создать аккаунт
        </button>

        <div class="pt-4 border-t border-gray-100 dark:border-zinc-800 text-center">
            <span class="text-xs text-gray-500 dark:text-zinc-400">Уже есть аккаунт?</span>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline ms-1">
                Войти
            </a>
        </div>
    </form>
</x-guest-layout>
