<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold">Настройки</h1>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400">Управление интерфейсом и параметрами учета</p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition">
                ← На дашборд
            </a>
        </div>

        <form method="POST" action="{{ route('settings.update') }}" class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 space-y-6">
            @csrf
            @method('PUT')

            <!-- Блок: Интерфейс -->
            <div class="space-y-4">
                <h2 class="text-base font-semibold border-b border-gray-100 dark:border-zinc-800 pb-2">Интерфейс и модули</h2>

                <label class="flex items-start justify-between gap-4 cursor-pointer">
                    <div>
                        <div class="text-sm font-medium">Показывать переводы между счетами</div>
                        <div class="text-xs text-gray-500 dark:text-zinc-400 mt-0.5">
                            Если включено — переводы между вашими счетами отображаются в ленте операций на дашборде. Если выключено — показываются только доходы и расходы.
                        </div>
                    </div>
                    <input type="checkbox" name="show_transfers" value="1" {{ $showTransfers ? 'checked' : '' }}
                           class="mt-1 rounded border-gray-300 dark:border-zinc-700 text-blue-600 focus:ring-blue-500 dark:bg-zinc-800 w-5 h-5 cursor-pointer">
                </label>
            </div>

            <!-- Блок: Валюта (задел под автоконвертацию) -->
            <div class="space-y-4 pt-2">
                <h2 class="text-base font-semibold border-b border-gray-100 dark:border-zinc-800 pb-2">Финансовые параметры</h2>

                <div class="max-w-xs">
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Основная валюта сводки</label>
                    <select name="base_currency" class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        <option value="RUB" {{ $baseCurrency === 'RUB' ? 'selected' : '' }}>RUB — Российский рубль</option>
                        <option value="USD" {{ $baseCurrency === 'USD' ? 'selected' : '' }}>USD — Доллар США</option>
                        <option value="EUR" {{ $baseCurrency === 'EUR' ? 'selected' : '' }}>EUR — Евро</option>
                        <option value="KZT" {{ $baseCurrency === 'KZT' ? 'selected' : '' }}>KZT — Казахстанский тенге</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 dark:border-zinc-800 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                    Сохранить настройки
                </button>
            </div>
        </form>
    </div>
</x-app-layout>