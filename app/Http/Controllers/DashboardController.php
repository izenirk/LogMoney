<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\RecurringTransaction;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'month');
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));
        $showTransfers = (bool) $request->user()->getSetting('show_transfers', false);

        if ($period === 'custom_month' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $startDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
            $endDate = Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth();
        } else {
            $endDate = Carbon::now()->endOfDay();
            $startDate = match ($period) {
                'week' => Carbon::now()->startOfWeek(Carbon::MONDAY),
                'year' => Carbon::now()->startOfYear(),
                default => Carbon::now()->startOfMonth(),
            };
        }

        $accounts = Account::orderByDesc('is_default')->orderBy('id')->get();
        $defaultAccountId = $accounts->firstWhere('is_default', true)?->id ?? $accounts->first()?->id;
        $baseCurrency = $request->user()->getSetting('base_currency', 'RUB');
        $currencyService = app(\App\Services\CurrencyService::class);

        $totalBalance = $accounts->sum(function ($acc) use ($currencyService, $baseCurrency) {
            return $currencyService->convert((float) $acc->balance, $acc->currency, $baseCurrency);
        });

        // Базовый запрос транзакций за период
        $txQuery = Transaction::with(['category', 'account', 'toAccount'])
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

        // Если в настройках выключен показ переводов — показываем только доходы и расходы
        if (!$showTransfers) {
            $txQuery->where('type', '!=', 'transfer');
        }

        $transactions = $txQuery
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        // KPI считают только реальные доходы и расходы (переводы не завышают оборот)
        $income = $transactions->where('type', 'income')->sum('amount');
        $expense = $transactions->where('type', 'expense')->sum('amount');

        // Лимиты по категориям
        $limitDate = $period === 'custom_month' ? $startDate : Carbon::now();

        $categoriesWithLimits = Category::where('type', 'expense')
            ->whereNotNull('monthly_limit')
            ->withSum(['transactions as spent_this_month' => function ($query) use ($limitDate) {
                $query->where('type', 'expense')
                    ->whereMonth('date', $limitDate->month)
                    ->whereYear('date', $limitDate->year);
            }], 'amount')
            ->get();

        // 1. Расход по категориям и диаграмма расходов
        $expensesGrouped = $transactions->where('type', 'expense')
            ->groupBy('category_id')
            ->map(function ($items) use ($expense) {
                $cat = $items->first()->category;
                $sum = $items->sum('amount');
                return [
                    'category_id' => $cat?->id,
                    'name' => $cat->name,
                    'color' => $cat->color ?? '#3b82f6',
                    'amount' => $sum,
                    'count' => $items->count(),
                    'percent' => $expense > 0 ? round(($sum / $expense) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('amount')
            ->values();

        $chartLabels = $expensesGrouped->pluck('name');
        $chartValues = $expensesGrouped->pluck('amount');
        $chartColors = $expensesGrouped->pluck('color');

        // 2. Диаграмма доходов
        $incomesGrouped = $transactions->where('type', 'income')
            ->groupBy('category_id')
            ->map(function ($items) {
                $cat = $items->first()->category;
                return [
                    'name' => $cat->name,
                    'color' => $cat->color ?? '#10b981',
                    'amount' => $items->sum('amount'),
                ];
            })
            ->sortByDesc('amount')
            ->values();

        $incomeChartLabels = $incomesGrouped->pluck('name');
        $incomeChartValues = $incomesGrouped->pluck('amount');
        $incomeChartColors = $incomesGrouped->pluck('color');

        // 3. Столбчатый график за год (учитывает только income и expense)
        $targetYear = $period === 'custom_month' ? $startDate->year : Carbon::now()->year;
        $yearlyTransactions = Transaction::whereYear('date', $targetYear)
            ->whereIn('type', ['income', 'expense'])
            ->get();

        $barLabels = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
        $barIncome = [];
        $barExpense = [];

        for ($m = 1; $m <= 12; $m++) {
            $monthItems = $yearlyTransactions->filter(fn($tx) => $tx->date->month === $m);
            $barIncome[] = $monthItems->where('type', 'income')->sum('amount');
            $barExpense[] = $monthItems->where('type', 'expense')->sum('amount');
        }

        $categories = Category::all();

        $recurringTransactions = RecurringTransaction::with(['account', 'toAccount', 'category'])
            ->where('is_active', true)
            ->orderBy('next_run_date')
            ->limit(5)
            ->get();

        // карта расходов за выбранный месяц
        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;
        $leadingEmptyDays = $monthStart->dayOfWeekIso - 1;

        $monthExpenses = \App\Models\Transaction::where('type', 'expense')
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $dailyExpenses = $monthExpenses
            ->groupBy(fn($tx) => $tx->date->format('Y-m-d'))
            ->map(fn($items) => (float) $items->sum('amount'));

        $maxDailyExpense = $dailyExpenses->max() ?: 0;

        $calendarDays = collect(range(1, $daysInMonth))->map(function ($day) use ($monthStart, $dailyExpenses, $maxDailyExpense) {
            $date = $monthStart->copy()->day($day);
            $key = $date->format('Y-m-d');
            $spent = (float) ($dailyExpenses[$key] ?? 0);
            $ratio = $maxDailyExpense > 0 ? $spent / $maxDailyExpense : 0;

            $level = 0;
            if ($spent > 0) {
                $level = $ratio < 0.25 ? 1 : ($ratio < 0.5 ? 2 : ($ratio < 0.75 ? 3 : 4));
            }

            return [
                'day' => $day,
                'date' => $key,
                'spent' => $spent,
                'level' => $level,
            ];
        });

        // Финансовые цели (копилки)
        $goals = \App\Models\Goal::orderBy('is_completed')->orderBy('deadline')->get();


        return view('dashboard', compact(
            'accounts',
            'defaultAccountId',
            'categories',
            'totalBalance',
            'income',
            'expense',
            'transactions',
            'categoriesWithLimits',
            'expensesGrouped',
            'chartLabels',
            'chartValues',
            'chartColors',
            'incomeChartLabels',
            'incomeChartValues',
            'incomeChartColors',
            'period',
            'selectedMonth',
            'barLabels',
            'barIncome',
            'barExpense',
            'targetYear',
            'showTransfers',
            'recurringTransactions',
            'monthStart',
            'maxDailyExpense',
            'calendarDays',
            'goals',
            'leadingEmptyDays'
        ));
    }
}
