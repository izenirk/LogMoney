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
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m')); // например: 2026-12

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

        $accounts = Account::all();
        $totalBalance = $accounts->sum('balance');

        // Транзакции строго в границах выбранного периода (от $startDate до $endDate)
        $transactions = Transaction::with(['category', 'account'])
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('date')
            ->get();

        $income = $transactions->where('type', 'income')->sum('amount');
        $expense = $transactions->where('type', 'expense')->sum('amount');

        // Лимиты по категориям (за выбранный месяц, либо за текущий)
        $limitDate = $period === 'custom_month' ? $startDate : Carbon::now();

        $categoriesWithLimits = Category::where('type', 'expense')
            ->whereNotNull('monthly_limit')
            ->withSum(['transactions as spent_this_month' => function ($query) use ($limitDate) {
                $query->where('type', 'expense')
                    ->whereMonth('date', $limitDate->month)
                    ->whereYear('date', $limitDate->year);
            }], 'amount')
            ->get();

        // Данные для круговой диаграммы расходов
        $expensesByCategory = $transactions->where('type', 'expense')
            ->groupBy('category.name');

        $chartLabels = $expensesByCategory->keys()->values();
        $chartValues = $expensesByCategory->map(fn($items) => $items->sum('amount'))->values();
        $chartColors = $expensesByCategory->map(fn($items) => $items->first()->category->color ?? '#3b82f6')->values();
        // Данные для столбчатого графика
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
            'categories',
            'totalBalance',
            'income',
            'expense',
            'transactions',
            'categoriesWithLimits',
            'chartLabels',
            'chartValues',
            'chartColors',
            'period',
            'selectedMonth',
            'barLabels',
            'barIncome',
            'barExpense',
            'targetYear'
        ));
    }
}
