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
        $period = $request->get('period', 'month'); // week, month, year

        $startDate = match ($period) {
            'week' => Carbon::now()->startOfWeek(),
            'year' => Carbon::now()->startOfYear(),
            default => Carbon::now()->startOfMonth(),
        };

        $accounts = Account::all();
        $totalBalance = $accounts->sum('balance');

        // Транзакции за выбранный период
        $transactions = Transaction::with(['category', 'account'])
            ->where('date', '>=', $startDate)
            ->orderByDesc('date')
            ->get();

        $income = $transactions->where('type', 'income')->sum('amount');
        $expense = $transactions->where('type', 'expense')->sum('amount');

        // Лимиты по категориям (всегда за текущий месяц)
        $categoriesWithLimits = Category::where('type', 'expense')
            ->whereNotNull('monthly_limit')
            ->withSum(['transactions as spent_this_month' => function ($query) {
                $query->where('type', 'expense')
                    ->whereMonth('date', Carbon::now()->month)
                    ->whereYear('date', Carbon::now()->year);
            }], 'amount')
            ->get();

        // Данные для круговой диаграммы расходов
        $chartData = $transactions->where('type', 'expense')
            ->groupBy('category.name')
            ->map(fn($items) => $items->sum('amount'));

        $chartColors = $transactions->where('type', 'expense')
            ->groupBy('category.name')
            ->map(fn($items) => $items->first()->category->color ?? '#3b82f6');
        $categories = Category::all();

        return view('dashboard', compact(
            'accounts',
            'categories',
            'totalBalance',
            'income',
            'expense',
            'transactions',
            'categoriesWithLimits',
            'chartData',
            'chartColors',
            'period'
        ));
    }
}
