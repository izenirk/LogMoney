<x-app-layout>
    <div x-data="{ provider: 'custom_webhook' }" class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold">Интеграция с банками</h1>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400">
                    Автоматический импорт операций по API или через Push/SMS-уведомления
                </p>
            </div>
            <a href="{{ route('dashboard') }}"
                class="px-3.5 py-2 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition">
                ← На дашборд
            </a>
        </div>

        <!-- Форма добавления подключения -->
        <form method="POST" action="{{ route('banks.store') }}"
            class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 space-y-4">
            @csrf
            <h2 class="text-base font-semibold">Новое подключение</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                    <input type="text" name="name" required placeholder="Т-Банк / Сбер / Точка"
                        class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Счёт в
                        LogMoney</label>
                    <select name="account_id" required
                        class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Способ
                        получения</label>
                    <select name="provider" x-model="provider"
                        class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        <option value="custom_webhook">Webhook (Push / SMS с телефона)</option>
                        <option value="generic_json">Внешний JSON API (Bearer)</option>
                    </select>
                </div>
            </div>

            <!-- Поля для Универсального JSON API -->
            <fieldset x-show="provider === 'generic_json'" :disabled="provider !== 'generic_json'"
                style="display: none;" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">URL API
                        эндпоинта</label>
                    <input type="url" name="endpoint_url" placeholder="https://..."
                        class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">API Токен (если
                        нужен)</label>
                    <input type="password" name="api_token" placeholder="Необязательно"
                        class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                </div>
            </fieldset>

            <div class="flex justify-end pt-2">
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    + Подключить банк
                </button>
            </div>
        </form>

        <!-- Список активных подключений -->
        <div class="space-y-4">
            @forelse ($connections as $conn)
                <div
                    class="bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-gray-200 dark:border-zinc-800 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-base">{{ $conn->name }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[11px] bg-gray-100 dark:bg-zinc-800">
                                    {{ $conn->provider_label }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[11px] {{ $conn->is_active ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300' : 'bg-zinc-200 dark:bg-zinc-800 text-zinc-500' }}">
                                    {{ $conn->is_active ? 'Активно' : 'Пауза' }}
                                </span>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-zinc-400 mt-1">
                                Счёт: <strong>{{ $conn->account->name }}</strong>
                                @if ($conn->last_synced_at)
                                    • Последняя синхронизация: {{ $conn->last_synced_at->format('d.m.Y H:i') }}
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($conn->provider !== 'custom_webhook')
                                <form method="POST" action="{{ route('banks.sync', $conn) }}">
                                    @csrf
                                    <button type="submit"
                                        class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                        ↻ Синхронизировать
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('banks.toggle', $conn) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 text-xs font-medium transition">
                                    {{ $conn->is_active ? 'Пауза' : 'Включить' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('banks.destroy', $conn) }}"
                                onsubmit="return confirm('Удалить подключение? Уже загруженные операции останутся.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="p-1.5 text-xs text-gray-400 hover:text-rose-500">✕</button>
                            </form>
                        </div>
                    </div>

                    @if ($conn->last_error)
                        <div
                            class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 text-xs">
                            Ошибка: {{ $conn->last_error }}
                        </div>
                    @endif

                    @if ($conn->provider === 'custom_webhook')
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-zinc-800/70 text-xs space-y-1.5">
                            <div class="font-medium text-gray-600 dark:text-zinc-300">URL для отправки уведомлений с
                                телефона (POST JSON):</div>
                            <code
                                class="block p-2 rounded-lg bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-700 break-all select-all">
                                {{ route('webhooks.bank', $conn) }}?token={{ $conn->credentials['webhook_secret'] ?? '' }}
                            </code>
                            <div class="text-[11px] text-gray-400">
                                Тело запроса: <code>{"text": "{текст_пуша_или_смс}"}</code> или <code>{"amount": 500,
                                    "type": "expense", "description": "Кофе"}</code>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div
                    class="bg-white dark:bg-zinc-900 p-8 rounded-2xl border border-gray-200 dark:border-zinc-800 text-center text-sm text-gray-500">
                    Подключений пока нет. Добавьте первое подключение выше.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
