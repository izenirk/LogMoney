<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'month'); // week, month, year, custom_month
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));

        if ($period === 'custom_month' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $startDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
            $endDate = Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth();
        } else {
            $endDate = Carbon::now()->endOfDay();
            $startDate = match ($period) {
                'week' => Carbon::now()->startOfWeek(),
                'year' => Carbon::now()->startOfYear(),
                default => Carbon::now()->startOfMonth(),
            };
        }

        $accounts = Account::orderByDesc('is_default')->orderBy('id')->get();
        $defaultAccountId = $accounts->firstWhere('is_default', true)?->id ?? $accounts->first()?->id;
        $totalBalance = $accounts->sum('balance');

        // Транзакции за выбранный период
        $transactions = Transaction::with(['category', 'account'])
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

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

        // Данные для круговой диаграммы расходов и сводки "Расход по категориям"
        $expensesGrouped = $transactions->where('type', 'expense')
            ->groupBy('category_id')
            ->map(function ($items) use ($expense) {
                $cat = $items->first()->category;
                $sum = $items->sum('amount');
                return [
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

        // Данные для круговой диаграммы доходов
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

        // Данные для столбчатого графика за год
        $targetYear = $period === 'custom_month' ? $startDate->year : Carbon::now()->year;
        $yearlyTransactions = Transaction::whereYear('date', $targetYear)->get();

        $barLabels = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
        $barIncome = [];
        $barExpense = [];

        for ($m = 1; $m <= 12; $m++) {
            $monthItems = $yearlyTransactions->filter(fn($tx) => $tx->date->month === $m);
            $barIncome[] = $monthItems->where('type', 'income')->sum('amount');
            $barExpense[] = $monthItems->where('type', 'expense')->sum('amount');
        }

        $categories = Category::all();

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
            'targetYear'
        ));
    }
}
