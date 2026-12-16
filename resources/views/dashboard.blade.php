<x-app-layout>
    <div x-data="{ modalTransaction: false, modalAccount: false, modalCategory: false }">

        <!-- Верхняя панель управления: Периоды + Кнопки действий -->
        <div class="flex items-center justify-between mb-8">
                        <!-- Переключатель периода + Выбор конкретного месяца -->
            <div class="flex items-center gap-3">
                <div class="inline-flex rounded-xl bg-white dark:bg-zinc-900 p-1 border border-gray-200 dark:border-zinc-800">
                    <a href="{{ route('dashboard', ['period' => 'week']) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ $period === 'week' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Неделя
                    </a>
                    <a href="{{ route('dashboard', ['period' => 'month']) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ $period === 'month' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Текущий месяц
                    </a>
                    <a href="{{ route('dashboard', ['period' => 'year']) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ $period === 'year' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Год
                    </a>
                </div>

                <!-- Выбор любого месяца -->
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
                    <input type="hidden" name="period" value="custom_month">
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()"
                           class="rounded-xl bg-white dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 text-sm py-2 px-3 dark:[color-scheme:dark] cursor-pointer {{ $period === 'custom_month' ? 'ring-2 ring-blue-600' : '' }}">
                </form>
            </div>


            <!-- Кнопки быстрого создания -->
            <div class="flex items-center gap-3">
                <button type="button" @click="modalAccount = true" class="px-4 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-sm font-medium transition">
                    + Счет
                </button>
                <button type="button" @click="modalCategory = true" class="px-4 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-sm font-medium transition">
                    + Категория / Лимит
                </button>
                <button type="button" @click="modalTransaction = true" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                    + Добавить операцию
                </button>
            </div>
        </div>

        <!-- 3 KPI карточки -->
        <div class="grid grid-cols-3 gap-6 mb-8">
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-sm text-gray-500 dark:text-zinc-400 mb-1">Общий баланс</div>
                <div class="text-3xl font-bold">{{ number_format($totalBalance, 2, '.', ' ') }} ₽</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-sm text-gray-500 dark:text-zinc-400 mb-1">Доходы за период</div>
                <div class="text-3xl font-bold text-emerald-600 dark:text-emerald-400">+{{ number_format($income, 2, '.', ' ') }} ₽</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-sm text-gray-500 dark:text-zinc-400 mb-1">Расходы за период</div>
                <div class="text-3xl font-bold text-rose-600 dark:text-rose-400">-{{ number_format($expense, 2, '.', ' ') }} ₽</div>
            </div>
        </div>

        <!-- Основная сетка дашборда (12 колонок) -->
        <div class="grid grid-cols-12 gap-6">

            <!-- Левая часть (8 колонок): График + Последние транзакции -->
            <div class="col-span-8 space-y-6">

                <!-- Инфографика расходов -->
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-lg font-semibold mb-4">Структура расходов</h2>
                    @if($chartValues->isEmpty())
                    <div class="h-64 flex items-center justify-center text-gray-400 dark:text-zinc-500 text-sm">
                        Нет расходов за выбранный период для построения графика
                    </div>
                    @else
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="expensesChart"></canvas>
                    </div>
                    @endif
                </div>

                <!-- Таблица транзакций -->
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-lg font-semibold mb-4">Операции за период</h2>
                    @if($transactions->isEmpty())
                    <p class="text-sm text-gray-400 dark:text-zinc-500">Операций пока нет. Нажмите «+ Добавить операцию».</p>
                    @else
                    <div class="divide-y divide-gray-100 dark:divide-zinc-800">
                        @foreach($transactions as $tx)
                        <div class="py-3.5 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-3 h-3 rounded-full" style="background-color: {{ $tx->category->color }}"></span>
                                <div>
                                    <div class="font-medium text-sm">{{ $tx->category->name }}</div>
                                    <div class="text-xs text-gray-400 dark:text-zinc-500">
                                        {{ $tx->account->name }} • {{ $tx->date->format('d.m.Y') }}
                                        @if($tx->description) — {{ $tx->description }} @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="font-semibold text-sm {{ $tx->type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-zinc-100' }}">
                                    {{ $tx->type === 'income' ? '+' : '-' }}{{ number_format($tx->amount, 2, '.', ' ') }} ₽
                                </span>
                                <form method="POST" action="{{ route('transactions.destroy', $tx) }}" onsubmit="return confirm('Удалить операцию? Баланс пересчитается.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-gray-400 hover:text-red-500">✕</button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>

            <!-- Правая часть (4 колонки): Счета и Лимиты -->
            <div class="col-span-4 space-y-6">

                <!-- Счета -->
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-lg font-semibold mb-4">Мои счета</h2>
                    @if($accounts->isEmpty())
                    <p class="text-sm text-gray-400 dark:text-zinc-500">Создайте первый счет, чтобы учитывать финансы.</p>
                    @else
                    <div class="space-y-3">
                        @foreach($accounts as $acc)
                        <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-zinc-800/60 flex items-center justify-between">
                            <div>
                                <div class="font-medium text-sm">{{ $acc->name }}</div>
                                <div class="text-xs text-gray-400">{{ $acc->currency }}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-sm">{{ number_format($acc->balance, 2, '.', ' ') }}</span>
                                <form method="POST" action="{{ route('accounts.destroy', $acc) }}" onsubmit="return confirm('Удалить счет и все его операции?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-gray-400 hover:text-red-500">✕</button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <!-- Месячные лимиты -->
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-lg font-semibold mb-4">Лимиты на месяц</h2>
                    @if($categoriesWithLimits->isEmpty())
                    <p class="text-sm text-gray-400 dark:text-zinc-500">Лимиты не заданы. Укажите лимит при создании категории расходов.</p>
                    @else
                    <div class="space-y-4">
                        @foreach($categoriesWithLimits as $cat)
                        @php
                        $spent = $cat->spent_this_month ?? 0;
                        $percent = min(100, round(($spent / $cat->monthly_limit) * 100));
                        $isOver = $spent > $cat->monthly_limit;
                        @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1.5">
                                <span class="font-medium">{{ $cat->name }}</span>
                                <span class="{{ $isOver ? 'text-rose-500 font-bold' : 'text-gray-500 dark:text-zinc-400' }}">
                                    {{ number_format($spent, 0, '.', ' ') }} / {{ number_format($cat->monthly_limit, 0, '.', ' ') }} ₽
                                </span>
                            </div>
                            <div class="w-full h-2 bg-gray-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all {{ $isOver ? 'bg-rose-500' : 'bg-blue-600' }}"
                                    style="width: {{ $percent }}%; background-color: {{ $isOver ? '' : $cat->color }}">
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <!-- Все категории -->
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-lg font-semibold mb-4">Мои категории</h2>
                    @if($categories->isEmpty())
                    <p class="text-sm text-gray-400 dark:text-zinc-500">Категорий пока нет.</p>
                    @else
                    <div class="flex flex-wrap gap-2 w-full">
                        @foreach($categories as $cat)
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-zinc-800/80 border border-gray-200 dark:border-zinc-700 text-xs">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $cat->color }}"></span>
                            <span class="font-medium">{{ $cat->name }}</span>
                            <span class="text-gray-400">({{ $cat->type === 'income' ? '+' : '-' }})</span>

                            <form method="POST" action="{{ route('categories.destroy', $cat) }}"
                                onsubmit="return confirm('Удалить категорию «{{ $cat->name }}»? Все операции в ней также удалятся.')"
                                class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-rose-500 ml-1 font-bold">✕</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

            </div>
        </div>

        <!-- МОДАЛЬНОЕ ОКНО: Добавить транзакцию -->
        <div x-show="modalTransaction" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
            <div @click.away="modalTransaction = false" class="bg-white dark:bg-zinc-900 w-full max-w-md p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Новая операция</h3>
                <form method="POST" action="{{ route('transactions.store') }}"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium mb-1">Счет</label>
                        <select name="account_id" required class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->balance }} {{ $acc->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Категория</label>
                        <select name="category_id" required class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type === 'income' ? 'Доход' : 'Расход' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Сумма</label>
                            <input type="number" step="0.01" name="amount" required placeholder="1500" class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                        </div>
                        <div>

                            <div x-data="{ 
                                selectedDate: '{{ date('Y-m-d') }}',
                                setDaysAgo(days) {
                                    const d = new Date();
                                    d.setDate(d.getDate() - days);
                                    // Корректируем часовой пояс, чтобы дата не сдвигалась
                                    const offset = d.getTimezoneOffset() * 60000;
                                    this.selectedDate = new Date(d.getTime() - offset).toISOString().split('T')[0];
                                }
                            }">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400">Дата</label>
                                    <div class="flex gap-1.5">
                                        <button type="button" @click="setDaysAgo(0)"
                                            class="px-2 py-0.5 text-[11px] rounded bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white transition">
                                            Сегодня
                                        </button>
                                        <button type="button" @click="setDaysAgo(1)"
                                            class="px-2 py-0.5 text-[11px] rounded bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white transition">
                                            Вчера
                                        </button>
                                    </div>
                                </div>
                                <input type="date" name="date" x-model="selectedDate" max="{{ date('Y-m-d') }}" required
                                    class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                            </div>

                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Комментарий</label>
                        <input type="text" name="description" placeholder="Необязательно" class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTransaction = false" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- МОДАЛЬНОЕ ОКНО: Создать счет -->
        <div x-show="modalAccount" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
            <div @click.away="modalAccount = false" class="bg-white dark:bg-zinc-900 w-full max-w-md p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Создать счет</h3>
                <form method="POST" action="{{ route('accounts.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium mb-1">Название счета</label>
                        <input type="text" name="name" required placeholder="Например: Основная карта" class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Начальный баланс</label>
                            <input type="number" step="0.01" name="balance" value="0" required class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Валюта</label>
                            <input type="text" name="currency" value="RUB" maxlength="3" required class="w-full rounded-xl border-gray-300 dark:border-zinc-700 dark:bg-zinc-800 text-sm uppercase">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalAccount = false" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium">Создать</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- МОДАЛЬНОЕ ОКНО: Создать категорию -->
        <div x-show="modalCategory" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
            <div @click.away="modalCategory = false" class="bg-white dark:bg-zinc-900 w-full max-w-md p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Новая категория</h3>
                <form method="POST" action="{{ route('categories.store') }}" x-data="{ catType: 'expense' }" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                        <input type="text" name="name" required placeholder="Продукты, Зарплата, Транспорт..." class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Тип</label>
                            <select name="type" x-model="catType" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                <option value="expense">Расход</option>
                                <option value="income">Доход</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Цвет на графике</label>
                            <input type="color" name="color" value="#3b82f6" class="w-full h-10 rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 cursor-pointer">
                        </div>
                    </div>
                    <div x-show="catType === 'expense'">
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Месячный лимит (необязательно)</label>
                        <input type="number" step="0.01" name="monthly_limit" placeholder="Например: 25000" class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalCategory = false" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>

            </div>
        </div>

    </div>

    @if($chartValues->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('expensesChart');

            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{
                        data: @json($chartValues),
                        backgroundColor: @json($chartColors),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#9ca3af',
                                font: {
                                    size: 13
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
    @endif
</x-app-layout>