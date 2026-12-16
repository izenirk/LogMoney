<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with(['account', 'category'])
            ->orderByDesc('date')
            ->paginate(20);
            
        $accounts = Account::all();
        $categories = Category::all();

        return view('transactions.index', compact('transactions', 'accounts', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'description' => 'nullable|string|max:255',
        ]);

        // Находим счет и категорию (GlobalScope гарантирует, что они принадлежат текущему юзеру)
        $account = Account::findOrFail($validated['account_id']);
        $category = Category::findOrFail($validated['category_id']);

        // Берем тип (доход или расход) прямо из выбранной категории
        $validated['type'] = $category->type;

        DB::transaction(function () use ($validated, $account) {
            Transaction::create($validated);

            // Обновляем баланс счета
            if ($validated['type'] === 'income') {
                $account->increment('balance', $validated['amount']);
            } else {
                $account->decrement('balance', $validated['amount']);
            }
        });

        return back()->with('success', 'Транзакция проведена');
    }

    public function destroy(Transaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $account = $transaction->account;

            // Возвращаем деньги на счет при удалении транзакции
            if ($transaction->type === 'income') {
                $account->decrement('balance', $transaction->amount);
            } else {
                $account->increment('balance', $transaction->amount);
            }

            $transaction->delete();
        });

        return back()->with('success', 'Транзакция отменена, баланс пересчитан');
    }
}
