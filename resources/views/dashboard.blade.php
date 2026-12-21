<x-app-layout>
    <div x-data="window.dashboardPage({
        defaultAccountId: '{{ $defaultAccountId }}',
        dashboardUrl: '{{ route('dashboard') }}'
    })" x-init="initDashboard()" @open-new-transaction.window="openNewTransaction()"
        @keydown.window="handleHotkeys($event)">

        <!-- Верхняя панель управления -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between mb-6 sm:mb-8 gap-3 sm:gap-4">

            <!-- Переключатель периода + Выбор конкретного месяца -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                <div
                    class="grid grid-cols-3 sm:inline-flex rounded-xl bg-white dark:bg-zinc-900 p-1 border border-gray-200 dark:border-zinc-800">
                    <a href="{{ route('dashboard', ['period' => 'week']) }}"
                        class="text-center px-2.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition {{ $period === 'week' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Неделя
                    </a>
                    <a href="{{ route('dashboard', ['period' => 'month']) }}"
                        class="text-center px-2.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition whitespace-nowrap {{ $period === 'month' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Месяц
                    </a>
                    <a href="{{ route('dashboard', ['period' => 'year']) }}"
                        class="text-center px-2.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition {{ $period === 'year' ? 'bg-blue-600 text-white' : 'text-gray-600 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white' }}">
                        Год
                    </a>
                </div>

                <!-- Выбор любого месяца -->
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
                    <input type="hidden" name="period" value="custom_month">
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()"
                        class="w-full sm:w-auto rounded-xl bg-white dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 text-xs sm:text-sm py-2 px-3 dark:[color-scheme:dark] cursor-pointer {{ $period === 'custom_month' ? 'ring-2 ring-blue-600' : '' }}">
                </form>
            </div>

            <!-- Кнопки быстрого создания -->
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5">
                <button type="button" @click="modalAccount = true"
                    class="px-3 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition text-center">
                    + Счет
                </button>
                <button type="button" @click="modalCategory = true"
                    class="px-3 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition text-center">
                    + Категория
                </button>
                <button type="button" @click="modalTransfer = true"
                    class="px-3 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition text-center">
                    ⇄ Перевод
                </button>
                <button type="button" @click="openNewTransaction()"
                    class="px-3.5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition text-center">
                    + Операция
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div
                class="mb-4 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- 3 KPI карточки -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-6 sm:mb-8">
            <div class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400 mb-1">Общий баланс</div>
                <div class="text-2xl sm:text-3xl font-bold truncate">{{ number_format($totalBalance, 2, '.', ' ') }}
                    {{ $baseCurrency ?? 'RUB' }}
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400 mb-1">Доходы за период</div>
                <div class="text-2xl sm:text-3xl font-bold text-emerald-600 dark:text-emerald-400 truncate">
                    +{{ number_format($income, 2, '.', ' ') }} {{ $baseCurrency ?? 'RUB' }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400 mb-1">Расходы за период</div>
                <div class="text-2xl sm:text-3xl font-bold text-rose-600 dark:text-rose-400 truncate">
                    -{{ number_format($expense, 2, '.', ' ') }} {{ $baseCurrency ?? 'RUB' }}</div>
            </div>
        </div>

        <!-- Основная сетка дашборда -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Левая часть (на десктопе 8 колонок): Графики + Расход по категориям + Календарь трат + Таблица операций -->
            <div class="lg:col-span-8 space-y-6">

                <!-- 2 круговые диаграммы: Структура расходов и Структура доходов -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                    <div
                        class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                        <h2 class="text-base sm:text-lg font-semibold mb-4">Структура расходов</h2>
                        @if ($chartValues->isEmpty())
                            <div
                                class="h-52 sm:h-60 flex items-center justify-center text-gray-400 dark:text-zinc-500 text-sm text-center">
                                Нет расходов за выбранный период
                            </div>
                        @else
                            <div class="h-52 sm:h-60 relative">
                                <canvas id="expensesChart"></canvas>
                            </div>
                        @endif
                    </div>

                    <div
                        class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                        <h2 class="text-base sm:text-lg font-semibold mb-4">Структура доходов</h2>
                        @if ($incomeChartValues->isEmpty())
                            <div
                                class="h-52 sm:h-60 flex items-center justify-center text-gray-400 dark:text-zinc-500 text-sm text-center">
                                Нет доходов за выбранный период
                            </div>
                        @else
                            <div class="h-52 sm:h-60 relative">
                                <canvas id="incomesChart"></canvas>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Столбчатый график по месяцам -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-base sm:text-lg font-semibold mb-4">Динамика за {{ $targetYear }} год</h2>
                    <div class="h-52 sm:h-60 relative">
                        <canvas id="yearlyChart"></canvas>
                    </div>
                </div>

                <!-- Календарь трат (тепловая карта) -->
                @if (isset($calendarDays))
                    @php
                        $monthsRu = [
                            1 => 'Январь',
                            2 => 'Февраль',
                            3 => 'Март',
                            4 => 'Апрель',
                            5 => 'Май',
                            6 => 'Июнь',
                            7 => 'Июль',
                            8 => 'Август',
                            9 => 'Сентябрь',
                            10 => 'Октябрь',
                            11 => 'Ноябрь',
                            12 => 'Декабрь',
                        ];
                        $calendarTitle = isset($monthStart)
                            ? $monthsRu[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y')
                            : $selectedMonth;
                    @endphp
                    <div
                        class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                        <div class="flex items-center justify-between mb-4 gap-2">
                            <div>
                                <h2 class="text-base sm:text-lg font-semibold">Календарь трат</h2>
                                <p class="text-[11px] text-gray-400 dark:text-zinc-500">
                                    {{ $calendarTitle }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1 text-[10px] text-gray-400">
                                <span>Меньше</span>
                                <span class="w-3 h-3 rounded bg-gray-100 dark:bg-zinc-800"></span>
                                <span class="w-3 h-3 rounded bg-rose-200 dark:bg-rose-950"></span>
                                <span class="w-3 h-3 rounded bg-rose-300 dark:bg-rose-800"></span>
                                <span class="w-3 h-3 rounded bg-rose-500 dark:bg-rose-600"></span>
                                <span class="w-3 h-3 rounded bg-rose-700 dark:bg-rose-400"></span>
                                <span>Больше</span>
                            </div>
                        </div>

                        <!-- Заголовки дней недели (Пн — Вс) -->
                        <div
                            class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-medium text-gray-400 dark:text-zinc-500 mb-1.5">
                            <div>Пн</div>
                            <div>Вт</div>
                            <div>Ср</div>
                            <div>Чт</div>
                            <div>Пт</div>
                            <div class="text-rose-400 dark:text-rose-400/80">Сб</div>
                            <div class="text-rose-400 dark:text-rose-400/80">Вс</div>
                        </div>

                        <div class="grid grid-cols-7 gap-1.5 text-center">
                            {{-- Пустые ячейки до первого дня месяца --}}
                            @for ($i = 0; $i < ($leadingEmptyDays ?? $monthStart->dayOfWeekIso - 1); $i++)
                                <div class="py-2 rounded-lg bg-transparent"></div>
                            @endfor

                            {{-- Дни месяца --}}
                            @foreach ($calendarDays as $day)
                                @php
                                    $levelClass = match ($day['level']) {
                                        1 => 'bg-rose-200 dark:bg-rose-950 text-rose-900 dark:text-rose-200',
                                        2 => 'bg-rose-300 dark:bg-rose-800 text-rose-950 dark:text-rose-100',
                                        3 => 'bg-rose-500 dark:bg-rose-600 text-white',
                                        4 => 'bg-rose-700 dark:bg-rose-400 text-white dark:text-zinc-950 font-bold',
                                        default => 'bg-gray-50 dark:bg-zinc-800/60 text-gray-400 dark:text-zinc-500',
                                    };
                                @endphp
                                <div title="{{ $day['date'] }}: {{ number_format($day['spent'], 2, '.', ' ') }} {{ $baseCurrency ?? 'RUB' }}"
                                    class="py-2 rounded-lg text-xs transition {{ $levelClass }}">
                                    <div>{{ $day['day'] }}</div>
                                    @if ($day['spent'] > 0)
                                        <div class="text-[9px] opacity-85 truncate px-0.5">
                                            {{ number_format($day['spent'], 0, '.', ' ') }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Детализация: Расход по категориям за период (с кликом для фильтрации) -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-base sm:text-lg font-semibold">Расход по категориям</h2>
                            <p class="text-[11px] text-gray-400 dark:text-zinc-500">Нажмите на категорию, чтобы
                                отфильтровать операции</p>
                        </div>
                        @if ($expense > 0)
                            <span class="text-xs text-gray-400 dark:text-zinc-500">Всего:
                                {{ number_format($expense, 2, '.', ' ') }} {{ $baseCurrency ?? 'RUB' }}</span>
                        @endif
                    </div>

                    @if ($expensesGrouped->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">Нет расходов за выбранный период.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($expensesGrouped as $item)
                                @php $catId = $item['category_id'] ?? null; @endphp
                                <div @click="toggleCategoryFilter({{ $catId ?? 'null' }}, {{ json_encode($item['name']) }})"
                                    class="p-2.5 -mx-2.5 rounded-xl cursor-pointer transition border"
                                    :class="filterCategoryId === {{ $catId ?? 'null' }} ?
                                        'bg-blue-50/80 dark:bg-blue-950/40 border-blue-500/60 ring-1 ring-blue-500/40' :
                                        'border-transparent hover:bg-gray-50 dark:hover:bg-zinc-800/60'">
                                    <div class="flex items-center justify-between text-xs sm:text-sm mb-1.5 gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                                :style="{ backgroundColor: '{{ $item['color'] }}' }"></span>
                                            <span class="font-medium truncate">{{ $item['name'] }}</span>
                                            <span class="text-xs text-gray-400 shrink-0">({{ $item['count'] }})</span>
                                        </div>
                                        <div class="flex items-center gap-2.5 shrink-0">
                                            <span
                                                class="text-xs text-gray-400 dark:text-zinc-500">{{ $item['percent'] }}%</span>
                                            <span
                                                class="font-semibold">{{ number_format($item['amount'], 2, '.', ' ') }}
                                                {{ $baseCurrency ?? 'RUB' }}</span>
                                        </div>
                                    </div>
                                    <div class="w-full h-2 bg-gray-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300"
                                            :style="{
                                                width: '{{ $item['percent'] }}%',
                                                backgroundColor: '{{ $item['color'] }}'
                                            }">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Таблица транзакций -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-3">
                        <div>
                            <h2 class="text-base sm:text-lg font-semibold">Операции за период</h2>
                            <p class="text-[11px] text-gray-400 dark:text-zinc-500">Нажмите на операцию, чтобы
                                посмотреть детали</p>
                        </div>

                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <input type="text" x-model="search" placeholder="Поиск..."
                                class="rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-xs py-2 px-3 flex-1 sm:w-56">

                            <a href="{{ route('transactions.export') }}"
                                class="px-3 py-2 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white text-xs font-medium transition whitespace-nowrap shrink-0">
                                ↓ CSV
                            </a>
                        </div>
                    </div>

                    <!-- Активные фильтры -->
                    <div x-show="filterCategoryId !== null || filterAccountId !== null" style="display: none;"
                        class="flex flex-wrap items-center gap-2 mb-4 text-xs">
                        <span class="text-gray-400 dark:text-zinc-500">Фильтры:</span>

                        <template x-if="filterCategoryId !== null">
                            <button type="button" @click="filterCategoryId = null; filterCategoryName = ''"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 font-medium hover:opacity-85 transition">
                                <span>Категория: <strong x-text="filterCategoryName"></strong></span>
                                <span>✕</span>
                            </button>
                        </template>

                        <template x-if="filterAccountId !== null">
                            <button type="button" @click="filterAccountId = null; filterAccountName = ''"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 font-medium hover:opacity-85 transition">
                                <span>Счёт: <strong x-text="filterAccountName"></strong></span>
                                <span>✕</span>
                            </button>
                        </template>

                        <button type="button" @click="resetFilters()"
                            class="text-gray-500 dark:text-zinc-400 hover:text-gray-900 dark:hover:text-white underline ml-1">
                            Сбросить всё
                        </button>
                    </div>

                    @if ($transactions->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">Операций пока нет. Нажмите «+ Операция».
                        </p>
                    @else
                        <div class="divide-y divide-gray-100 dark:divide-zinc-800">
                            @foreach ($transactions as $tx)
                                @php
                                    $isTransfer = $tx->type === 'transfer';
                                    $titleText = $isTransfer
                                        ? 'Перевод: ' .
                                            $tx->account->name .
                                            ' → ' .
                                            ($tx->toAccount?->name ?? 'Удаленный счет')
                                        : $tx->category?->name ?? 'Без категории';
                                    $dotColor = $isTransfer ? '#3b82f6' : $tx->category?->color ?? '#3b82f6';
                                    $prefix = $isTransfer ? '⇄ ' : ($tx->type === 'income' ? '+' : '-');
                                    $amountFormatted =
                                        $prefix .
                                        number_format($tx->amount, 2, '.', ' ') .
                                        ' ' .
                                        $tx->account->currency;
                                    $accountLabel = $isTransfer
                                        ? $tx->account->name . ' → ' . ($tx->toAccount?->name ?? 'Удаленный счет')
                                        : $tx->account->name;

                                    $searchText = mb_strtolower(
                                        $titleText . ' ' . ($tx->description ?? '') . ' ' . $accountLabel,
                                    );
                                    $hasReceipt = !empty($tx->receipt_path);
                                    $receiptUrl = $hasReceipt ? route('transactions.receipt', $tx) : '';
                                    $receiptIsPdf = $hasReceipt && str_ends_with(strtolower($tx->receipt_path), '.pdf');

                                    $txPayload = [
                                        'id' => $tx->id,
                                        'category' => $titleText,
                                        'color' => $dotColor,
                                        'type' => $tx->type,
                                        'amount' => $amountFormatted,
                                        'raw_amount' => number_format((float) $tx->amount, 2, '.', ''),
                                        'account' => $accountLabel,
                                        'account_id' => $tx->account_id,
                                        'to_account_id' => $tx->to_account_id,
                                        'category_id' => $tx->category_id,
                                        'date' => $tx->date->format('d.m.Y'),
                                        'raw_date' => $tx->date->format('Y-m-d'),
                                        'created_at' => $tx->created_at ? $tx->created_at->format('d.m.Y H:i') : '',
                                        'description' => $tx->description ?? '',
                                        'has_receipt' => $hasReceipt,
                                        'receipt_url' => $receiptUrl,
                                        'receipt_is_pdf' => $receiptIsPdf,
                                    ];
                                @endphp
                                <div x-show="matchesTransaction({
                                    category_id: {{ $tx->category_id ?? 'null' }},
                                    account_id: {{ $tx->account_id }},
                                    to_account_id: {{ $tx->to_account_id ?? 'null' }},
                                    search_text: {{ json_encode($searchText) }}
                                })"
                                    @click="openTxDetails({{ json_encode($txPayload) }})"
                                    class="py-3.5 px-2 -mx-2 rounded-xl flex items-center justify-between gap-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition">
                                    <div class="flex items-start sm:items-center gap-3 min-w-0">
                                        <span class="w-3 h-3 rounded-full shrink-0 mt-1 sm:mt-0"
                                            :style="{ backgroundColor: '{{ $dotColor }}' }"></span>
                                        <div class="min-w-0">
                                            <div class="font-medium text-sm truncate">{{ $titleText }}</div>
                                            <div class="text-xs text-gray-400 dark:text-zinc-500 break-words">
                                                {{ $accountLabel }} • {{ $tx->date->format('d.m.Y') }}
                                                @if ($hasReceipt)
                                                    <span
                                                        class="inline-flex items-center px-1.5 py-0.2 rounded bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 text-[10px] font-medium ml-1"
                                                        title="Прикреплен чек">
                                                        🧾 Чек
                                                    </span>
                                                @endif
                                                @if ($tx->description)
                                                    — {{ $tx->description }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5 sm:gap-4 shrink-0">
                                        <span
                                            class="font-semibold text-xs sm:text-sm whitespace-nowrap {{ $isTransfer ? 'text-blue-600 dark:text-blue-400' : ($tx->type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-zinc-100') }}">
                                            {{ $prefix }}{{ number_format($tx->amount, 2, '.', ' ') }}
                                            {{ $tx->account->currency }}
                                        </span>
                                        <form method="POST" action="{{ route('transactions.destroy', $tx) }}"
                                            @click.stop
                                            onsubmit="return confirm('Удалить операцию? Баланс пересчитается.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-1 text-xs text-gray-400 hover:text-rose-500">✕</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Правая часть (на десктопе 4 колонки): Счета, Лимиты, Цели, Регулярные платежи, Категории -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Счета -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-base sm:text-lg font-semibold mb-4">Мои счета</h2>
                    @if ($accounts->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">Создайте первый счет, чтобы учитывать
                            финансы.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($accounts as $acc)
                                <div @click="toggleAccountFilter({{ $acc->id }}, {{ json_encode($acc->name) }})"
                                    class="p-3.5 rounded-xl bg-gray-50 dark:bg-zinc-800/60 flex items-center justify-between gap-2 cursor-pointer transition border"
                                    :class="filterAccountId === {{ $acc->id }} ?
                                        'bg-blue-50/80 dark:bg-blue-950/40 border-blue-500 ring-1 ring-blue-500/40' :
                                        '{{ $acc->is_default ? 'border-blue-500/40' : 'border-transparent hover:border-gray-300 dark:hover:border-zinc-700' }}'">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-medium text-sm truncate">{{ $acc->name }}</span>
                                            @if ($acc->is_default)
                                                <span
                                                    class="px-1.5 py-0.5 text-[10px] font-medium rounded-md bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 shrink-0">
                                                    Основной
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-400">{{ $acc->currency }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span
                                            class="font-bold text-sm whitespace-nowrap">{{ number_format($acc->balance, 2, '.', ' ') }}</span>

                                        @if (!$acc->is_default)
                                            <form method="POST" action="{{ route('accounts.default', $acc) }}"
                                                @click.stop>
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="p-1 text-xs text-gray-400 hover:text-amber-500 transition"
                                                    title="Сделать счетом по умолчанию">☆</button>
                                            </form>
                                        @else
                                            <span class="p-1 text-xs text-amber-500"
                                                title="Счет по умолчанию">★</span>
                                        @endif

                                        <form method="POST" action="{{ route('accounts.destroy', $acc) }}"
                                            @click.stop onsubmit="return confirm('Удалить счет и все его операции?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-1 text-xs text-gray-400 hover:text-rose-500">✕</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Месячные лимиты -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-base sm:text-lg font-semibold mb-4">Лимиты на месяц</h2>
                    @if ($categoriesWithLimits->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">Лимиты не заданы. Укажите лимит при
                            создании или редактировании категории расходов.</p>
                    @else
                        <div class="space-y-4">
                            @foreach ($categoriesWithLimits as $cat)
                                @php
                                    $spent = $cat->spent_this_month ?? 0;
                                    $percent = min(100, round(($spent / $cat->monthly_limit) * 100));
                                    $isOver = $spent > $cat->monthly_limit;
                                @endphp
                                <div>
                                    <div class="flex justify-between items-center text-xs mb-1.5 gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="font-medium truncate">{{ $cat->name }}</span>
                                            <button type="button"
                                                @click="openEditCategory({ id: {{ $cat->id }}, name: {{ json_encode($cat->name) }}, type: '{{ $cat->type }}', color: '{{ $cat->color }}', monthly_limit: '{{ $cat->monthly_limit }}' })"
                                                class="p-1 text-gray-400 hover:text-blue-500 transition shrink-0"
                                                title="Редактировать категорию">
                                                ✎
                                            </button>
                                        </div>
                                        <span
                                            class="shrink-0 {{ $isOver ? 'text-rose-500 font-bold' : 'text-gray-500 dark:text-zinc-400' }}">
                                            {{ number_format($spent, 0, '.', ' ') }} /
                                            {{ number_format($cat->monthly_limit, 0, '.', ' ') }}
                                            {{ $baseCurrency ?? 'RUB' }}
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-gray-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300 {{ $isOver ? 'bg-rose-500' : 'bg-blue-600' }}"
                                            :style="{ width: '{{ $percent }}%' }"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Финансовые цели -->
                @if (isset($goals))
                    <div
                        class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                        <div class="flex items-center justify-between mb-4 gap-2">
                            <h2 class="text-base sm:text-lg font-semibold">Финансовые цели</h2>
                            <button type="button" @click="modalGoal = true"
                                class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white text-xs font-medium transition shrink-0">
                                + Цель
                            </button>
                        </div>

                        @if ($goals->isEmpty())
                            <p class="text-sm text-gray-400 dark:text-zinc-500">Целей пока нет. Создайте копилку, чтобы
                                отслеживать прогресс.</p>
                        @else
                            <div class="space-y-4">
                                @foreach ($goals as $goal)
                                    @php
                                        $target = max(0.01, (float) $goal->target_amount);
                                        $current = (float) $goal->current_amount;
                                        $percent = min(100, round(($current / $target) * 100));
                                        $hasFunds = $current > 0;
                                    @endphp
                                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-zinc-800/60 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                                    :style="{ backgroundColor: '{{ $goal->color ?? '#3b82f6' }}' }"></span>
                                                <span class="font-medium text-sm truncate">{{ $goal->name }}</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button"
                                                    @click="openGoalContribute({ id: {{ $goal->id }}, name: {{ json_encode($goal->name) }}, account_id: {{ $goal->account_id ?? 'null' }}, current_amount: {{ (float) $goal->current_amount }} })"
                                                    class="px-2 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold transition">
                                                    Внести / Снять
                                                </button>
                                                <form method="POST" action="{{ route('goals.destroy', $goal) }}"
                                                    @if ($hasFunds) onsubmit="return false;"
                                                    @else
                                                    onsubmit="return confirm('Удалить цель «{{ $goal->name }}»?')" @endif>
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" @disabled($hasFunds)
                                                        title="{{ $hasFunds ? 'Сначала снимите средства с цели' : 'Удалить цель' }}"
                                                        class="p-1 text-xs transition {{ $hasFunds ? 'text-gray-300 dark:text-zinc-600 cursor-not-allowed' : 'text-gray-400 hover:text-rose-500' }}">✕</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="flex justify-between text-xs text-gray-500 dark:text-zinc-400">
                                            <span>{{ number_format($current, 0, '.', ' ') }} /
                                                {{ number_format($target, 0, '.', ' ') }}
                                                {{ $baseCurrency ?? 'RUB' }}</span>
                                            <span>{{ $percent }}%</span>
                                        </div>

                                        <div
                                            class="w-full h-2 bg-gray-200 dark:bg-zinc-700 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300"
                                                :style="{
                                                    width: '{{ $percent }}%',
                                                    backgroundColor: '{{ $goal->color ?? '#3b82f6' }}'
                                                }">
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Ближайшие регулярные платежи -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <div class="flex items-center justify-between mb-4 gap-2">
                        <h2 class="text-base sm:text-lg font-semibold">Регулярные платежи</h2>
                        <a href="{{ route('recurring.index') }}"
                            class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white text-xs font-medium transition shrink-0">
                            Все / + Добавить
                        </a>
                    </div>

                    @if ($recurringTransactions->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">
                            Нет активных шаблонов. Нажмите «Все / + Добавить», чтобы настроить подписки или зарплату.
                        </p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($recurringTransactions as $rec)
                                @php
                                    $isTransfer = $rec->type === 'transfer';
                                    $isDue = $rec->next_run_date->lte(\Carbon\Carbon::today());
                                    $dotColor = $isTransfer ? '#3b82f6' : $rec->category?->color ?? '#3b82f6';
                                @endphp
                                <div
                                    class="p-3 rounded-xl bg-gray-50 dark:bg-zinc-800/60 border {{ $isDue ? 'border-amber-400/70' : 'border-transparent' }} flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                                :style="{ backgroundColor: '{{ $dotColor }}' }"></span>
                                            <span
                                                class="font-medium text-xs sm:text-sm truncate">{{ $rec->name }}</span>
                                        </div>
                                        <div
                                            class="text-[11px] {{ $isDue ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-gray-400 dark:text-zinc-500' }}">
                                            {{ $rec->next_run_date->format('d.m.Y') }} •
                                            {{ number_format($rec->amount, 0, '.', ' ') }}
                                            {{ $baseCurrency ?? 'RUB' }}
                                        </div>
                                    </div>

                                    <form method="POST" action="{{ route('recurring.run', $rec) }}"
                                        class="shrink-0">
                                        @csrf
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold transition">
                                            ▶ Провести
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Все категории -->
                <div
                    class="bg-white dark:bg-zinc-900 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800">
                    <h2 class="text-base sm:text-lg font-semibold mb-4">Мои категории</h2>
                    @if ($categories->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-zinc-500">Категорий пока нет.</p>
                    @else
                        <div class="flex flex-wrap gap-2 w-full">
                            @foreach ($categories as $cat)
                                <div
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-zinc-800/80 border border-gray-200 dark:border-zinc-700 text-xs max-w-full">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                        :style="{ backgroundColor: '{{ $cat->color }}' }"></span>
                                    <span class="font-medium truncate">{{ $cat->name }}</span>
                                    <span
                                        class="text-gray-400 shrink-0">({{ $cat->type === 'income' ? '+' : '-' }})</span>

                                    <button type="button"
                                        @click="openEditCategory({ id: {{ $cat->id }}, name: {{ json_encode($cat->name) }}, type: '{{ $cat->type }}', color: '{{ $cat->color }}', monthly_limit: '{{ $cat->monthly_limit ?? '' }}' })"
                                        class="text-gray-400 hover:text-blue-500 ml-1 shrink-0"
                                        title="Редактировать категорию">
                                        ✎
                                    </button>

                                    <form method="POST" action="{{ route('categories.destroy', $cat) }}"
                                        onsubmit="return confirm('Удалить категорию «{{ $cat->name }}»? Все операции в ней также удалятся, а балансы пересчитаются.')"
                                        class="inline shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="text-gray-400 hover:text-rose-500 ml-1 font-bold"
                                            title="Удалить категорию">✕</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>
        </div>


        <!-- МОДАЛЬНЫЕ ОКНА -->

        <!-- Детали операции -->
        <div x-show="modalTxDetails" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalTxDetails = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Детали операции</h3>
                    <button type="button" @click="modalTxDetails = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-lg">✕</button>
                </div>

                <div class="space-y-4">
                    <div class="p-4 rounded-xl bg-gray-50 dark:bg-zinc-800/70 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-3.5 h-3.5 rounded-full shrink-0"
                                :style="{ backgroundColor: selectedTx.color }"></span>
                            <span class="font-semibold text-base truncate" x-text="selectedTx.category"></span>
                        </div>
                        <span class="text-lg font-bold whitespace-nowrap"
                            :class="selectedTx.type === 'transfer' ? 'text-blue-600 dark:text-blue-400' : (selectedTx
                                .type === 'income' ? 'text-emerald-600 dark:text-emerald-400' :
                                'text-rose-600 dark:text-rose-400')"
                            x-text="selectedTx.amount"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs sm:text-sm">
                        <div class="p-3 rounded-xl border border-gray-100 dark:border-zinc-800">
                            <div class="text-gray-400 dark:text-zinc-500 text-xs mb-0.5">Тип операции</div>
                            <div class="font-medium"
                                x-text="selectedTx.type === 'transfer' ? 'Перевод между счетами' : (selectedTx.type === 'income' ? 'Доход' : 'Расход')">
                            </div>
                        </div>
                        <div class="p-3 rounded-xl border border-gray-100 dark:border-zinc-800">
                            <div class="text-gray-400 dark:text-zinc-500 text-xs mb-0.5">Счет</div>
                            <div class="font-medium truncate" x-text="selectedTx.account"></div>
                        </div>
                        <div class="p-3 rounded-xl border border-gray-100 dark:border-zinc-800">
                            <div class="text-gray-400 dark:text-zinc-500 text-xs mb-0.5">Дата операции</div>
                            <div class="font-medium" x-text="selectedTx.date"></div>
                        </div>
                        <div class="p-3 rounded-xl border border-gray-100 dark:border-zinc-800">
                            <div class="text-gray-400 dark:text-zinc-500 text-xs mb-0.5">Добавлено в систему</div>
                            <div class="font-medium" x-text="selectedTx.created_at || '—'"></div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl border border-gray-100 dark:border-zinc-800 text-xs sm:text-sm">
                        <div class="text-gray-400 dark:text-zinc-500 text-xs mb-1">Комментарий</div>
                        <div class="text-gray-700 dark:text-zinc-300 break-words"
                            x-text="selectedTx.description || 'Без комментария'"></div>
                    </div>

                    <template x-if="selectedTx.has_receipt">
                        <div class="p-3.5 rounded-xl border border-gray-100 dark:border-zinc-800 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-400 dark:text-zinc-500">Прикрепленный чек</span>
                                <div class="flex items-center gap-2">
                                    <a :href="selectedTx.receipt_url" target="_blank"
                                        class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                                        Открыть в новой вкладке ↗
                                    </a>
                                    <form method="POST" :action="'/transactions/' + selectedTx.id + '/receipt'"
                                        onsubmit="return confirm('Удалить прикрепленный чек?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-500 hover:underline">
                                            Удалить чек
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <template x-if="!selectedTx.receipt_is_pdf">
                                <a :href="selectedTx.receipt_url" target="_blank" class="block">
                                    <img :src="selectedTx.receipt_url" alt="Чек операции"
                                        class="max-h-56 w-auto rounded-xl border border-gray-200 dark:border-zinc-700 object-contain">
                                </a>
                            </template>

                            <template x-if="selectedTx.receipt_is_pdf">
                                <a :href="selectedTx.receipt_url" target="_blank"
                                    class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-gray-100 dark:bg-zinc-800 text-xs font-medium">
                                    📄 Открыть PDF-чек
                                </a>
                            </template>
                        </div>
                    </template>

                    <div class="flex items-center justify-between gap-2 pt-2">
                        <form method="POST" :action="'/transactions/' + selectedTx.id"
                            onsubmit="return confirm('Удалить операцию? Баланс пересчитается.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="px-3.5 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-xs sm:text-sm font-medium transition">
                                Удалить
                            </button>
                        </form>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="openEditTx()"
                                class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium transition">
                                Изменить
                            </button>
                            <button type="button" @click="modalTxDetails = false"
                                class="px-4 py-2 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 text-xs sm:text-sm font-medium transition">
                                Закрыть
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Редактирование операции -->
        <div x-show="modalEditTransaction" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalEditTransaction = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold"
                        x-text="editTx.type === 'transfer' ? 'Редактировать перевод' : 'Редактировать операцию'"></h3>
                    <button type="button" @click="modalEditTransaction = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-lg">✕</button>
                </div>

                <form method="POST" :action="'/transactions/' + editTx.id"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1"
                            x-text="editTx.type === 'transfer' ? 'Откуда списать' : 'Счет'"></label>
                        <select name="account_id" x-model="editTx.account_id" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->name }} ({{ $acc->balance }}
                                    {{ $acc->currency }}){{ $acc->is_default ? ' ★' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <template x-if="editTx.type === 'transfer'">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Куда
                                зачислить</label>
                            <select name="to_account_id" x-model="editTx.to_account_id" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->balance }}
                                        {{ $acc->currency }})</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <template x-if="editTx.type !== 'transfer'">
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Категория</label>
                            <select name="category_id" x-model="editTx.category_id" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}
                                        ({{ $cat->type === 'income' ? 'Доход' : 'Расход' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма</label>
                            <input type="number" step="0.01" inputmode="decimal" name="amount"
                                x-model="editTx.amount" required placeholder="0.00"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Дата</label>
                            <input type="date" name="date" x-model="editTx.date" max="{{ date('Y-m-d') }}"
                                required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Комментарий</label>
                        <input type="text" name="description" x-model="editTx.description"
                            placeholder="Необязательно"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditTransaction = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Новая операция -->
        <div x-show="modalTransaction" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalTransaction = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Новая операция</h3>
                    <button type="button" @click="modalTransaction = false; resetReceiptScanner()"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-lg">✕</button>
                </div>

                <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf

                    <!-- Блок сканирования, автообрезки и ручного кропа чека -->
                    <div
                        class="p-3.5 rounded-xl bg-gray-50 dark:bg-zinc-800/70 border border-dashed border-gray-300 dark:border-zinc-700 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-medium text-gray-600 dark:text-zinc-300">Чек
                                (автозаполнение)</span>
                            <div class="flex items-center gap-1.5">
                                <label
                                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer transition">
                                    Скан / Фото
                                    <input type="file" name="receipt" x-ref="receiptInput"
                                        accept="image/*,.pdf,application/pdf" capture="environment"
                                        @change="handleReceiptFile($event)" class="hidden">
                                </label>

                                <!-- Кнопка ручной обрезки -->
                                <button type="button"
                                    x-show="receiptScanner.originalFile && !receiptScanner.cropping && !receiptScanner.scanning"
                                    @click="openManualCrop()"
                                    class="px-2.5 py-1.5 rounded-lg bg-gray-200 dark:bg-zinc-700 hover:bg-blue-600 hover:text-white text-xs font-medium transition"
                                    title="Поправить границы чека вручную">
                                    Обрезать
                                </button>

                                <!-- Сброс чека -->
                                <button type="button" x-show="receiptScanner.previewUrl || receiptScanner.status"
                                    @click="resetReceiptScanner()"
                                    class="px-2 py-1.5 rounded-lg bg-gray-200 dark:bg-zinc-700 text-xs text-gray-600 dark:text-zinc-300 hover:text-rose-500"
                                    title="Убрать чек">
                                    ✕
                                </button>
                            </div>
                        </div>

                        <!-- Прогресс распознавания -->
                        <div x-show="receiptScanner.scanning" class="space-y-1">
                            <div class="flex justify-between text-[11px] text-blue-600 dark:text-blue-400">
                                <span x-text="receiptScanner.status"></span>
                                <span x-text="receiptScanner.progress + '%'"></span>
                            </div>
                            <div class="w-full h-1.5 bg-gray-200 dark:bg-zinc-700 rounded-full overflow-hidden">
                                <div class="h-full bg-blue-600 transition-all duration-200"
                                    :style="{ width: receiptScanner.progress + '%' }"></div>
                            </div>
                        </div>

                        <!-- Статус после сканирования -->
                        <p x-show="!receiptScanner.scanning && !receiptScanner.cropping && receiptScanner.status"
                            class="text-[11px] text-emerald-600 dark:text-emerald-400" x-text="receiptScanner.status">
                        </p>

                        <!-- Режим поворота и ручной обрезки (Cropper.js) -->
                        <div x-show="receiptScanner.cropping" class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-gray-500 dark:text-zinc-400">Поверните и выделите
                                    чек</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="rotateCropper(-90)"
                                        class="px-2.5 py-1 rounded-lg bg-gray-200 dark:bg-zinc-700 hover:bg-blue-600 hover:text-white text-xs font-medium transition"
                                        title="Повернуть влево на 90°">
                                        ↺ −90°
                                    </button>
                                    <button type="button" @click="rotateCropper(90)"
                                        class="px-2.5 py-1 rounded-lg bg-gray-200 dark:bg-zinc-700 hover:bg-blue-600 hover:text-white text-xs font-medium transition"
                                        title="Повернуть вправо на 90°">
                                        ↻ +90°
                                    </button>
                                </div>
                            </div>

                            <div class="max-h-72 overflow-hidden rounded-xl bg-black/90">
                                <img x-ref="cropperImage" :src="receiptScanner.previewUrl" alt="Обрезка чека"
                                    class="block max-w-full">
                            </div>

                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" @click="cancelManualCrop()"
                                    class="px-3 py-1.5 rounded-lg bg-gray-200 dark:bg-zinc-700 text-xs font-medium">
                                    Без обрезки
                                </button>
                                <button type="button" @click="applyManualCrop()"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                    Готово и распознать
                                </button>
                            </div>
                        </div>

                        <!-- Миниатюра итогового (обрезанного) чека -->
                        <template x-if="receiptScanner.previewUrl && !receiptScanner.cropping">
                            <img :src="receiptScanner.previewUrl" alt="Предпросмотр чека"
                                class="max-h-40 w-auto rounded-lg border border-gray-200 dark:border-zinc-700 object-contain">
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Счет</label>
                        <select name="account_id" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}"
                                    {{ $acc->id === $defaultAccountId ? 'selected' : '' }}>
                                    {{ $acc->name }} ({{ $acc->balance }}
                                    {{ $acc->currency }}){{ $acc->is_default ? ' ★' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label
                            class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Категория</label>
                        <select name="category_id" x-ref="newTxCategory" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}
                                    ({{ $cat->type === 'income' ? 'Доход' : 'Расход' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма</label>
                            <input type="number" step="0.01" inputmode="decimal" name="amount"
                                x-ref="newTxAmount" required placeholder="0.00"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div x-data="{
                            selectedDate: '{{ date('Y-m-d') }}',
                            setDaysAgo(days) {
                                const d = new Date();
                                d.setDate(d.getDate() - days);
                                const offset = d.getTimezoneOffset() * 60000;
                                this.selectedDate = new Date(d.getTime() - offset).toISOString().split('T')[0];
                            }
                        }">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400">Дата</label>
                                <div class="flex gap-1">
                                    <button type="button" @click="setDaysAgo(0)"
                                        class="px-1.5 py-0.5 text-[10px] rounded bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white transition">Сегодня</button>
                                    <button type="button" @click="setDaysAgo(1)"
                                        class="px-1.5 py-0.5 text-[10px] rounded bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white transition">Вчера</button>
                                </div>
                            </div>
                            <input type="date" name="date" x-ref="newTxDate" x-model="selectedDate"
                                max="{{ date('Y-m-d') }}" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Комментарий</label>
                        <input type="text" name="description" x-ref="newTxDescription"
                            placeholder="Необязательно"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTransaction = false; resetReceiptScanner()"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" :disabled="receiptScanner.scanning || receiptScanner.cropping"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Создать счет -->
        <div x-show="modalAccount" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalAccount = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Создать счет</h3>
                <form method="POST" action="{{ route('accounts.store') }}"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название
                            счета</label>
                        <input type="text" name="name" required placeholder="Например: Основная карта"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Начальный
                                баланс</label>
                            <input type="number" step="0.01" inputmode="decimal" name="balance" value="0"
                                required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Валюта</label>
                            <input type="text" name="currency" value="RUB" maxlength="3" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_default" value="1"
                                class="rounded border-gray-300 dark:border-zinc-700 text-blue-600 dark:bg-zinc-800">
                            <span class="ms-2 text-xs text-gray-600 dark:text-zinc-400">Использовать как счет по
                                умолчанию</span>
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalAccount = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Создать</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Новая категория -->
        <div x-show="modalCategory" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalCategory = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Новая категория</h3>
                <form method="POST" action="{{ route('categories.store') }}" x-data="{ catType: 'expense' }"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                        <input type="text" name="name" required placeholder="Продукты, Зарплата, Транспорт..."
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Тип</label>
                            <select name="type" x-model="catType" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                <option value="expense">Расход</option>
                                <option value="income">Доход</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Цвет на
                                графике</label>
                            <input type="color" name="color" value="#3b82f6"
                                class="w-full h-10 rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 cursor-pointer">
                        </div>
                    </div>
                    <div x-show="catType === 'expense'">
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Месячный лимит
                            (необязательно)</label>
                        <input type="number" step="0.01" inputmode="decimal" name="monthly_limit"
                            placeholder="Например: 25000"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalCategory = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Перевод между счетами -->
        <div x-show="modalTransfer" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalTransfer = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Перевод между счетами</h3>
                <form method="POST" action="{{ route('transactions.transfer') }}"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Откуда
                            списать</label>
                        <select name="from_account_id" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}"
                                    {{ $acc->id === $defaultAccountId ? 'selected' : '' }}>
                                    {{ $acc->name }} ({{ $acc->balance }} {{ $acc->currency }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Куда
                            зачислить</label>
                        <select name="to_account_id" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->balance }}
                                    {{ $acc->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма
                                перевода</label>
                            <input type="number" step="0.01" inputmode="decimal" name="amount" required
                                placeholder="0.00"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Дата</label>
                            <input type="date" name="date" value="{{ date('Y-m-d') }}"
                                max="{{ date('Y-m-d') }}" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Комментарий</label>
                        <input type="text" name="description" placeholder="Необязательно"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTransfer = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Перевести</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Редактирование категории -->
        <div x-show="modalEditCategory" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalEditCategory = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Редактировать категорию</h3>
                <form method="POST" :action="'/categories/' + editCatId"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div class="sm:col-span-3">
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Наименование</label>
                            <input type="text" name="name" x-model="editCatName" required
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Цвет</label>
                            <input type="color" name="color" x-model="editCatColor"
                                class="w-full h-10 rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 cursor-pointer">
                        </div>
                    </div>

                    <div x-show="editCatType === 'expense'">
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Месячный лимит
                            (оставьте пустым, чтобы убрать)</label>
                        <input type="number" step="0.01" inputmode="decimal" name="monthly_limit"
                            x-model="editCatLimit" placeholder="Например: 20000"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditCategory = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Новая цель -->
        <div x-show="modalGoal" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalGoal = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Новая финансовая цель</h3>
                <form method="POST" action="{{ route('goals.store') }}"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                        <input type="text" name="name" required placeholder="Подушка безопасности, Отпуск..."
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Целевая
                                сумма</label>
                            <input type="number" step="0.01" inputmode="decimal" name="target_amount" required
                                placeholder="100000"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Цвет</label>
                            <input type="color" name="color" value="#3b82f6"
                                class="w-full h-10 rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 cursor-pointer">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Счёт для
                                списания</label>
                            <select name="account_id"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}"
                                        {{ $acc->id === $defaultAccountId ? 'selected' : '' }}>
                                        {{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Дедлайн</label>
                            <input type="date" name="deadline"
                                class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalGoal = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Создать</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Пополнение / снятие с цели -->
        <div x-show="modalGoalContribute" style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalGoalContribute = false"
                class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <h3 class="text-lg font-bold mb-1"
                    x-text="contributeGoal.direction === 'withdraw' ? 'Снять с цели' : 'Пополнить цель'"></h3>
                <p class="text-xs text-gray-500 dark:text-zinc-400 mb-1" x-text="contributeGoal.name"></p>
                <p class="text-[11px] text-gray-400 dark:text-zinc-500 mb-4"
                    x-text="'В цели: ' + Number(contributeGoal.current_amount || 0).toFixed(2)"></p>

                <form method="POST" :action="'/goals/' + contributeGoal.id + '/contribute'"
                    onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                    class="space-y-4">
                    @csrf

                    <input type="hidden" name="direction" :value="contributeGoal.direction">

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="contributeGoal.direction = 'deposit'"
                            :class="contributeGoal.direction === 'deposit' ?
                                'bg-blue-600 text-white border-blue-600' :
                                'bg-gray-50 dark:bg-zinc-800 text-gray-700 dark:text-zinc-300 border-gray-200 dark:border-zinc-700'"
                            class="py-2 rounded-xl border text-xs sm:text-sm font-semibold transition">
                            Внести
                        </button>

                        <button type="button" :disabled="Number(contributeGoal.current_amount || 0) <= 0"
                            @click="if (Number(contributeGoal.current_amount || 0) > 0) contributeGoal.direction = 'withdraw'"
                            :class="Number(contributeGoal.current_amount || 0) <= 0 ?
                                'bg-gray-100 dark:bg-zinc-800/40 text-gray-400 dark:text-zinc-600 border-gray-200 dark:border-zinc-800 cursor-not-allowed' :
                                (contributeGoal.direction === 'withdraw' ?
                                    'bg-amber-600 text-white border-amber-600' :
                                    'bg-gray-50 dark:bg-zinc-800 text-gray-700 dark:text-zinc-300 border-gray-200 dark:border-zinc-700'
                                )"
                            class="py-2 rounded-xl border text-xs sm:text-sm font-semibold transition">
                            Снять
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1"
                            x-text="contributeGoal.direction === 'withdraw' ? 'Зачислить на счёт' : 'Списать со счёта'"></label>
                        <select name="account_id" x-model="contributeGoal.account_id" required
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->balance }}
                                    {{ $acc->currency }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма</label>
                        <input type="number" step="0.01" inputmode="decimal" name="amount"
                            x-model="contributeGoal.amount" required placeholder="0.00"
                            class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalGoalContribute = false"
                            class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit"
                            :class="contributeGoal.direction === 'withdraw' ?
                                'bg-amber-600 hover:bg-amber-700' :
                                'bg-blue-600 hover:bg-blue-700'"
                            class="px-4 py-2 rounded-xl disabled:opacity-50 text-white text-sm font-medium transition"
                            x-text="contributeGoal.direction === 'withdraw' ? 'Снять' : 'Внести'"></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Плавающая кнопка быстрого добавления операции (FAB) -->
        <button type="button"
            x-show="!modalTransaction && !modalEditTransaction && !modalAccount && !modalCategory && !modalTransfer && !modalEditCategory && !modalTxDetails && !modalGoal && !modalGoalContribute"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-90"
            x-transition:enter-end="opacity-100 scale-100" @click="openNewTransaction()"
            aria-label="Добавить операцию" title="Новая операция (клавиша N)"
            class="fixed bottom-5 right-5 sm:bottom-8 sm:right-8 z-40 w-14 h-14 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-lg shadow-blue-600/30 flex items-center justify-center transition focus:outline-none focus:ring-4 focus:ring-blue-500/40">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.Chart === 'undefined') {
                return;
            }

            const doughnutOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#9ca3af',
                            boxWidth: 12,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            };

            const ctxExpenses = document.getElementById('expensesChart');
            if (ctxExpenses) {
                new window.Chart(ctxExpenses, {
                    type: 'doughnut',
                    data: {
                        labels: @json($chartLabels),
                        datasets: [{
                            data: @json($chartValues),
                            backgroundColor: @json($chartColors),
                            borderWidth: 0
                        }]
                    },
                    options: doughnutOptions
                });
            }

            const ctxIncomes = document.getElementById('incomesChart');
            if (ctxIncomes) {
                new window.Chart(ctxIncomes, {
                    type: 'doughnut',
                    data: {
                        labels: @json($incomeChartLabels),
                        datasets: [{
                            data: @json($incomeChartValues),
                            backgroundColor: @json($incomeChartColors),
                            borderWidth: 0
                        }]
                    },
                    options: doughnutOptions
                });
            }

            const ctxBar = document.getElementById('yearlyChart');
            if (ctxBar) {
                new window.Chart(ctxBar, {
                    type: 'bar',
                    data: {
                        labels: @json($barLabels),
                        datasets: [{
                                label: 'Доходы',
                                data: @json($barIncome),
                                backgroundColor: '#10b981',
                                borderRadius: 4
                            },
                            {
                                label: 'Расходы',
                                data: @json($barExpense),
                                backgroundColor: '#f43f5e',
                                borderRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: '#9ca3af',
                                    boxWidth: 12,
                                    font: {
                                        size: 11
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: '#9ca3af',
                                    font: {
                                        size: 10
                                    }
                                },
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                ticks: {
                                    color: '#9ca3af',
                                    font: {
                                        size: 10
                                    }
                                },
                                grid: {
                                    color: 'rgba(156, 163, 175, 0.1)'
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
