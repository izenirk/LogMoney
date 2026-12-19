<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use Illuminate\Http\Request;

class RecurringTransactionController extends Controller
{
    public function index()
    {
        $recurringTransactions = RecurringTransaction::with(['account', 'toAccount', 'category'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        $accounts = Account::orderByDesc('is_default')->orderBy('id')->get();
        $defaultAccountId = $accounts->firstWhere('is_default', true)?->id ?? $accounts->first()?->id;
        $categories = Category::all();

        $monthlyExpenseTotal = $recurringTransactions
            ->where('is_active', true)
            ->where('type', 'expense')
            ->sum(fn($item) => $this->toMonthlyAmount($item));

        $monthlyIncomeTotal = $recurringTransactions
            ->where('is_active', true)
            ->where('type', 'income')
            ->sum(fn($item) => $this->toMonthlyAmount($item));

        return view('recurring.index', compact(
            'recurringTransactions',
            'accounts',
            'defaultAccountId',
            'categories',
            'monthlyExpenseTotal',
            'monthlyIncomeTotal'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['auto_create'] = $request->boolean('auto_create');
        $validated['is_active'] = true;

        RecurringTransaction::create($validated);

        return back()->with('success', 'Шаблон регулярного платежа создан');
    }

    public function update(Request $request, RecurringTransaction $recurring)
    {
        $validated = $this->validatePayload($request);
        $validated['auto_create'] = $request->boolean('auto_create');

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $recurring->update($validated);

        return back()->with('success', 'Регулярный платеж обновлен');
    }

    public function runNow(RecurringTransaction $recurring)
    {
        $recurring->execute();

        return back()->with('success', "Операция «{$recurring->name}» проведена, следующая дата: {$recurring->next_run_date->format('d.m.Y')}");
    }

    public function skip(RecurringTransaction $recurring)
    {
        $recurring->skipNextRun();

        return back()->with('success', "Ближайший платеж пропущен. Новая дата: {$recurring->next_run_date->format('d.m.Y')}");
    }

    public function toggleActive(RecurringTransaction $recurring)
    {
        $recurring->update(['is_active' => !$recurring->is_active]);

        $status = $recurring->is_active ? 'возобновлен' : 'поставлен на паузу';
        return back()->with('success', "Платеж «{$recurring->name}» {$status}");
    }

    public function destroy(RecurringTransaction $recurring)
    {
        $recurring->delete();

        return back()->with('success', 'Шаблон регулярного платежа удален');
    }

    private function validatePayload(Request $request): array
    {
        $type = $request->input('type', 'expense');

        if ($type === 'transfer') {
            $validated = $request->validate([
                'type'          => 'required|in:transfer',
                'name'          => 'required|string|max:255',
                'account_id'    => 'required|exists:accounts,id|different:to_account_id',
                'to_account_id' => 'required|exists:accounts,id',
                'amount'        => 'required|numeric|min:0.01',
                'frequency'     => 'required|in:daily,weekly,biweekly,monthly,quarterly,yearly',
                'next_run_date' => 'required|date',
                'description'   => 'nullable|string|max:255',
            ], [
                'account_id.different' => 'Выберите два разных счета для регулярного перевода.',
            ]);

            $validated['category_id'] = null;
            return $validated;
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'account_id'    => 'required|exists:accounts,id',
            'category_id'   => 'required|exists:categories,id',
            'amount'        => 'required|numeric|min:0.01',
            'frequency'     => 'required|in:daily,weekly,biweekly,monthly,quarterly,yearly',
            'next_run_date' => 'required|date',
            'description'   => 'nullable|string|max:255',
        ]);

        $category = Category::findOrFail($validated['category_id']);
        $validated['type'] = $category->type;
        $validated['to_account_id'] = null;

        return $validated;
    }

    private function toMonthlyAmount(RecurringTransaction $item): float
    {
        return match ($item->frequency) {
            'daily'     => $item->amount * 30,
            'weekly'    => $item->amount * 4.33,
            'biweekly'  => $item->amount * 2.16,
            'quarterly' => $item->amount / 3,
            'yearly'    => $item->amount / 12,
            default     => (float) $item->amount,
        };
    }
}