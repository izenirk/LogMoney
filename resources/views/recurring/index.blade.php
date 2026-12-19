<x-app-layout>
    <div x-data="{
        modalCreate: false,
        modalEdit: false,

        createForm: {
            type: 'expense',
            name: '',
            account_id: '{{ $defaultAccountId }}',
            to_account_id: '{{ $accounts->first()?->id }}',
            category_id: '{{ $categories->first()?->id }}',
            amount: '',
            frequency: 'monthly',
            next_run_date: '{{ date('Y-m-d') }}',
            auto_create: false,
            description: ''
        },

        editForm: {
            id: null,
            type: 'expense',
            name: '',
            account_id: '',
            to_account_id: '',
            category_id: '',
            amount: '',
            frequency: 'monthly',
            next_run_date: '',
            auto_create: false,
            is_active: true,
            description: ''
        },

        openEdit(item) {
            this.editForm = {
                id: item.id,
                type: item.type,
                name: item.name,
                account_id: String(item.account_id || ''),
                to_account_id: String(item.to_account_id || ''),
                category_id: String(item.category_id || ''),
                amount: item.amount,
                frequency: item.frequency,
                next_run_date: item.next_run_date,
                auto_create: Boolean(item.auto_create),
                is_active: Boolean(item.is_active),
                description: item.description || ''
            };
            this.modalEdit = true;
        }
    }" class="space-y-6">

        <!-- Заголовок и действия -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold">Регулярные платежи и подписки</h1>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400">
                    Управление повторяющимися расходами, зарплатой и автопереводами
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="px-3.5 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 hover:border-blue-500 text-xs sm:text-sm font-medium transition">
                    ← На дашборд
                </a>
                <button type="button" @click="modalCreate = true"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
                    + Добавить шаблон
                </button>
            </div>
        </div>

        <!-- Сводка в месяц -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-zinc-900 p-4 sm:p-5 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs text-gray-500 dark:text-zinc-400 mb-1">Активных шаблонов</div>
                <div class="text-xl sm:text-2xl font-bold">{{ $recurringTransactions->where('is_active', true)->count() }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-4 sm:p-5 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs text-gray-500 dark:text-zinc-400 mb-1">Ожидаемые доходы / мес.</div>
                <div class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    +{{ number_format($monthlyIncomeTotal, 2, '.', ' ') }} ₽
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-900 p-4 sm:p-5 rounded-2xl border border-gray-200 dark:border-zinc-800">
                <div class="text-xs text-gray-500 dark:text-zinc-400 mb-1">Ожидаемые расходы / мес.</div>
                <div class="text-xl sm:text-2xl font-bold text-rose-600 dark:text-rose-400">
                    -{{ number_format($monthlyExpenseTotal, 2, '.', ' ') }} ₽
                </div>
            </div>
        </div>

        <!-- Список шаблонов -->
        @if($recurringTransactions->isEmpty())
            <div class="bg-white dark:bg-zinc-900 p-8 sm:p-12 rounded-2xl border border-gray-200 dark:border-zinc-800 text-center space-y-3">
                <div class="text-base sm:text-lg font-semibold">Шаблонов пока нет</div>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-zinc-400 max-w-md mx-auto">
                    Создайте регулярные платежи для аренды, интернета, подписок или зарплаты, чтобы проводить их в один клик или по расписанию.
                </p>
                <div class="pt-2">
                    <button type="button" @click="modalCreate = true"
                            class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition">
                        + Создать первый шаблон
                    </button>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($recurringTransactions as $rec)
                    @php
                        $isTransfer = $rec->type === 'transfer';
                        $isIncome = $rec->type === 'income';
                        $isDue = $rec->is_active && $rec->next_run_date->lte(\Carbon\Carbon::today());
                        $dotColor = $isTransfer ? '#3b82f6' : ($rec->category?->color ?? '#3b82f6');
                        $accountLabel = $isTransfer
                            ? ($rec->account?->name . ' → ' . ($rec->toAccount?->name ?? 'Удаленный счет'))
                            : ($rec->account?->name . ' • ' . ($rec->category?->name ?? 'Без категории'));

                        $payload = [
                            'id' => $rec->id,
                            'type' => $rec->type,
                            'name' => $rec->name,
                            'account_id' => $rec->account_id,
                            'to_account_id' => $rec->to_account_id,
                            'category_id' => $rec->category_id,
                            'amount' => number_format((float) $rec->amount, 2, '.', ''),
                            'frequency' => $rec->frequency,
                            'next_run_date' => $rec->next_run_date->format('Y-m-d'),
                            'auto_create' => $rec->auto_create,
                            'is_active' => $rec->is_active,
                            'description' => $rec->description ?? '',
                        ];
                    @endphp

                    <div class="bg-white dark:bg-zinc-900 p-5 rounded-2xl border {{ $isDue ? 'border-amber-400 dark:border-amber-500/60' : 'border-gray-200 dark:border-zinc-800' }} {{ !$rec->is_active ? 'opacity-60' : '' }} flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-3 h-3 rounded-full shrink-0" :style="{ backgroundColor: '{{ $dotColor }}' }"></span>
                                    <h3 class="font-bold text-base truncate">{{ $rec->name }}</h3>
                                </div>

                                <span class="font-bold text-base whitespace-nowrap {{ $isTransfer ? 'text-blue-600 dark:text-blue-400' : ($isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-zinc-100') }}">
                                    {{ $isTransfer ? '⇄ ' : ($isIncome ? '+' : '-') }}{{ number_format($rec->amount, 2, '.', ' ') }} ₽
                                </span>
                            </div>

                            <div class="text-xs text-gray-500 dark:text-zinc-400">
                                {{ $accountLabel }}
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-zinc-800 text-[11px] font-medium">
                                    {{ $rec->frequency_label }}
                                </span>

                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium {{ $isDue ? 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300' : 'bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-zinc-400' }}">
                                    {{ $isDue ? 'К оплате:' : 'След. дата:' }} {{ $rec->next_run_date->format('d.m.Y') }}
                                </span>

                                @if($rec->auto_create)
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 text-[11px] font-medium">
                                        Авто по расписанию
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-zinc-800 text-gray-500 dark:text-zinc-400 text-[11px]">
                                        Вручную
                                    </span>
                                @endif

                                @if(!$rec->is_active)
                                    <span class="px-2 py-0.5 rounded-md bg-zinc-200 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 text-[11px] font-medium">
                                        На паузе
                                    </span>
                                @endif
                            </div>

                            @if($rec->description)
                                <p class="text-xs text-gray-400 dark:text-zinc-500 pt-1">{{ $rec->description }}</p>
                            @endif
                        </div>

                        <!-- Панель действий над шаблоном -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-100 dark:border-zinc-800">
                            <div class="flex items-center gap-1.5">
                                @if($rec->is_active)
                                    <form method="POST" action="{{ route('recurring.run', $rec) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                            ▶ Провести
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('recurring.skip', $rec) }}" onsubmit="return confirm('Пропустить текущий платеж и перенести дату на следующий период?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 text-xs font-medium transition" title="Пропустить ближайшую дату">
                                            Пропустить
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5">
                                <!-- Пауза / Возобновить -->
                                <form method="POST" action="{{ route('recurring.toggle', $rec) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 text-xs font-medium transition">
                                        {{ $rec->is_active ? '⏸ Пауза' : '▶ Включить' }}
                                    </button>
                                </form>

                                <!-- Редактировать -->
                                <button type="button" @click="openEdit({{ json_encode($payload) }})"
                                        class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 hover:bg-blue-600 hover:text-white text-xs font-medium transition"
                                        title="Редактировать шаблон">
                                    ✎ Изменить
                                </button>

                                <!-- Удалить -->
                                <form method="POST" action="{{ route('recurring.destroy', $rec) }}" onsubmit="return confirm('Удалить шаблон «{{ $rec->name }}»? Уже созданные операции останутся в истории.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-xl text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs transition" title="Удалить">
                                        ✕
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif


        <!-- МОДАЛЬНОЕ ОКНО: СОЗДАНИЕ ШАБЛОНА -->
        <div x-show="modalCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalCreate = false" class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Новый регулярный платеж</h3>
                    <button type="button" @click="modalCreate = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-lg">✕</button>
                </div>

                <form method="POST" action="{{ route('recurring.store') }}"
                      onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                      class="space-y-4">
                    @csrf

                    <!-- Переключатель типа шаблона -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Тип шаблона</label>
                        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-gray-100 dark:bg-zinc-800">
                            <button type="button" @click="createForm.type = 'expense'"
                                    :class="createForm.type !== 'transfer' ? 'bg-white dark:bg-zinc-900 shadow-sm font-semibold text-blue-600 dark:text-blue-400' : 'text-gray-500 dark:text-zinc-400'"
                                    class="py-1.5 rounded-lg text-xs transition">
                                Доход / Расход
                            </button>
                            <button type="button" @click="createForm.type = 'transfer'"
                                    :class="createForm.type === 'transfer' ? 'bg-white dark:bg-zinc-900 shadow-sm font-semibold text-blue-600 dark:text-blue-400' : 'text-gray-500 dark:text-zinc-400'"
                                    class="py-1.5 rounded-lg text-xs transition">
                                Перевод между счетами
                            </button>
                        </div>
                        <input type="hidden" name="type" :value="createForm.type">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                        <input type="text" name="name" x-model="createForm.name" required placeholder="Аренда квартиры, Интернет, Зарплата..."
                               class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1"
                                   x-text="createForm.type === 'transfer' ? 'Откуда списать' : 'Счет'"></label>
                            <select name="account_id" x-model="createForm.account_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <template x-if="createForm.type === 'transfer'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Куда зачислить</label>
                                <select name="to_account_id" x-model="createForm.to_account_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        <template x-if="createForm.type !== 'transfer'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Категория</label>
                                <select name="category_id" x-model="createForm.category_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type === 'income' ? '+' : '-' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма</label>
                            <input type="number" step="0.01" inputmode="decimal" name="amount" x-model="createForm.amount" required placeholder="0.00"
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Периодичность</label>
                            <select name="frequency" x-model="createForm.frequency" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                <option value="daily">Ежедневно</option>
                                <option value="weekly">Еженедельно</option>
                                <option value="biweekly">Раз в 2 недели</option>
                                <option value="monthly">Ежемесячно</option>
                                <option value="quarterly">Ежеквартально</option>
                                <option value="yearly">Ежегодно</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Ближайшая дата</label>
                            <input type="date" name="next_run_date" x-model="createForm.next_run_date" required
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Комментарий</label>
                            <input type="text" name="description" x-model="createForm.description" placeholder="Необязательно"
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="auto_create" value="1" x-model="createForm.auto_create" class="rounded border-gray-300 dark:border-zinc-700 text-blue-600 dark:bg-zinc-800">
                            <span class="ms-2 text-xs text-gray-600 dark:text-zinc-400">Создавать операцию автоматически по расписанию</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalCreate = false" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Создать</button>
                    </div>
                </form>
            </div>
        </div>


        <!-- МОДАЛЬНОЕ ОКНО: РЕДАКТИРОВАНИЕ ШАБЛОНА -->
        <div x-show="modalEdit" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="modalEdit = false" class="bg-white dark:bg-zinc-900 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-zinc-800 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Редактировать шаблон</h3>
                    <button type="button" @click="modalEdit = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-lg">✕</button>
                </div>

                <form method="POST" :action="'/recurring/' + editForm.id"
                      onsubmit="if(this.dataset.submitted) return false; this.dataset.submitted = 'true'; this.querySelector('button[type=submit]').disabled = true;"
                      class="space-y-4">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="type" :value="editForm.type">

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Название</label>
                        <input type="text" name="name" x-model="editForm.name" required
                               class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1"
                                   x-text="editForm.type === 'transfer' ? 'Откуда списать' : 'Счет'"></label>
                            <select name="account_id" x-model="editForm.account_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <template x-if="editForm.type === 'transfer'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Куда зачислить</label>
                                <select name="to_account_id" x-model="editForm.to_account_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        <template x-if="editForm.type !== 'transfer'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Категория</label>
                                <select name="category_id" x-model="editForm.category_id" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type === 'income' ? '+' : '-' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Сумма</label>
                            <input type="number" step="0.01" inputmode="decimal" name="amount" x-model="editForm.amount" required
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Периодичность</label>
                            <select name="frequency" x-model="editForm.frequency" required class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                                <option value="daily">Ежедневно</option>
                                <option value="weekly">Еженедельно</option>
                                <option value="biweekly">Раз в 2 недели</option>
                                <option value="monthly">Ежемесячно</option>
                                <option value="quarterly">Ежеквартально</option>
                                <option value="yearly">Ежегодно</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Следующая дата</label>
                            <input type="date" name="next_run_date" x-model="editForm.next_run_date" required
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm dark:[color-scheme:dark]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Комментарий</label>
                            <input type="text" name="description" x-model="editForm.description"
                                   class="w-full rounded-xl bg-gray-50 dark:bg-zinc-800 border-gray-200 dark:border-zinc-700 text-sm">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" name="auto_create" value="1" x-model="editForm.auto_create" class="rounded border-gray-300 dark:border-zinc-700 text-blue-600 dark:bg-zinc-800">
                            <span class="ms-2 text-xs text-gray-600 dark:text-zinc-400">Создавать операцию автоматически по расписанию</span>
                        </label>

                        <label class="flex items-center cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-gray-300 dark:border-zinc-700 text-blue-600 dark:bg-zinc-800">
                            <span class="ms-2 text-xs text-gray-600 dark:text-zinc-400">Шаблон активен</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700 dark:hover:text-zinc-300">Отмена</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>