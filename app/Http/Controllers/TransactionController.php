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
        $transactions = Transaction::with(['account', 'toAccount', 'category'])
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

        $account = Account::findOrFail($validated['account_id']);
        $category = Category::findOrFail($validated['category_id']);

        $validated['type'] = $category->type;

        DB::transaction(function () use ($validated, $account) {
            Transaction::create($validated);

            if ($validated['type'] === 'income') {
                $account->increment('balance', $validated['amount']);
            } else {
                $account->decrement('balance', $validated['amount']);
            }
        });

        return back()->with('success', 'Транзакция проведена');
    }

public function update(Request $request, Transaction $transaction)
    {
        if ($transaction->type === 'transfer') {
            $validated = $request->validate([
                'account_id'    => 'required|exists:accounts,id|different:to_account_id',
                'to_account_id' => 'required|exists:accounts,id',
                'amount'        => 'required|numeric|min:0.01',
                'date'          => 'required|date',
                'description'   => 'nullable|string|max:255',
            ], [
                'account_id.different' => 'Выберите два разных счета для перевода.',
            ]);

            $newFromAccount = Account::findOrFail($validated['account_id']);
            $newToAccount = Account::findOrFail($validated['to_account_id']);

            DB::transaction(function () use ($transaction, $validated, $newFromAccount, $newToAccount) {
                // Откатываем старый перевод
                if ($transaction->account) {
                    $transaction->account->increment('balance', $transaction->amount);
                }
                if ($transaction->toAccount) {
                    $transaction->toAccount->decrement('balance', $transaction->amount);
                }

                // Обновляем запись
                $transaction->update([
                    'account_id'    => $newFromAccount->id,
                    'to_account_id' => $newToAccount->id,
                    'amount'        => $validated['amount'],
                    'date'          => $validated['date'],
                    'description'   => $validated['description'] ?? null,
                ]);

                // Применяем новый перевод к актуальным моделям счетов
                $newFromAccount->fresh()->decrement('balance', $validated['amount']);
                $newToAccount->fresh()->increment('balance', $validated['amount']);
            });

            return back()->with('success', 'Перевод обновлен, балансы счетов пересчитаны');
        }

        $validated = $request->validate([
            'account_id'  => 'required|exists:accounts,id',
            'category_id' => 'required|exists:categories,id',
            'amount'      => 'required|numeric|min:0.01',
            'date'        => 'required|date',
            'description' => 'nullable|string|max:255',
        ]);

        $newAccount = Account::findOrFail($validated['account_id']);
        $newCategory = Category::findOrFail($validated['category_id']);
        $newType = $newCategory->type;

        DB::transaction(function () use ($transaction, $validated, $newAccount, $newType) {
            // Откатываем влияние старой операции на старый счет
            $oldAccount = $transaction->account;
            if ($oldAccount) {
                if ($transaction->type === 'income') {
                    $oldAccount->decrement('balance', $transaction->amount);
                } else {
                    $oldAccount->increment('balance', $transaction->amount);
                }
            }

            // Обновляем поля транзакции
            $transaction->update([
                'account_id'  => $newAccount->id,
                'category_id' => $validated['category_id'],
                'type'        => $newType,
                'amount'      => $validated['amount'],
                'date'        => $validated['date'],
                'description' => $validated['description'] ?? null,
            ]);

            // Применяем новую сумму к актуальному балансу выбранного счета
            $freshNewAccount = $newAccount->fresh();
            if ($newType === 'income') {
                $freshNewAccount->increment('balance', $validated['amount']);
            } else {
                $freshNewAccount->decrement('balance', $validated['amount']);
            }
        });

        return back()->with('success', 'Операция обновлена, баланс пересчитан');
    }

    public function destroy(Transaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            if ($transaction->type === 'transfer') {
                $fromAccount = $transaction->account;
                $toAccount = $transaction->toAccount;

                if ($fromAccount) {
                    $fromAccount->increment('balance', $transaction->amount);
                }
                if ($toAccount) {
                    $toAccount->decrement('balance', $transaction->amount);
                }
            } else {
                $account = $transaction->account;

                if ($transaction->type === 'income') {
                    $account->decrement('balance', $transaction->amount);
                } else {
                    $account->increment('balance', $transaction->amount);
                }
            }

            $transaction->delete();
        });

        return back()->with('success', 'Операция отменена, баланс пересчитан');
    }

    // Перевод между своими счетами с сохранением в историю
    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'from_account_id' => 'required|exists:accounts,id|different:to_account_id',
            'to_account_id'   => 'required|exists:accounts,id',
            'amount'          => 'required|numeric|min:0.01',
            'date'            => 'nullable|date',
            'description'     => 'nullable|string|max:255',
        ], [
            'from_account_id.different' => 'Выберите два разных счета для перевода.',
        ]);

        $fromAccount = Account::findOrFail($validated['from_account_id']);
        $toAccount = Account::findOrFail($validated['to_account_id']);

        DB::transaction(function () use ($fromAccount, $toAccount, $validated) {
            $fromAccount->decrement('balance', $validated['amount']);
            $toAccount->increment('balance', $validated['amount']);

            Transaction::create([
                'account_id'    => $fromAccount->id,
                'to_account_id' => $toAccount->id,
                'category_id'   => null,
                'type'          => 'transfer',
                'amount'        => $validated['amount'],
                'date'          => $validated['date'] ?? now()->toDateString(),
                'description'   => $validated['description'] ?? null,
            ]);
        });

        return back()->with('success', "Переведено {$validated['amount']} со счета «{$fromAccount->name}» на «{$toAccount->name}»");
    }

    // Экспорт операций в CSV
    public function export()
    {
        $transactions = Transaction::with(['account', 'toAccount', 'category'])
            ->orderByDesc('date')
            ->get();

        $filename = 'logmoney_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Дата', 'Тип', 'Категория / Направление', 'Счет', 'Сумма', 'Комментарий'], ';');

            foreach ($transactions as $tx) {
                if ($tx->type === 'transfer') {
                    $typeLabel = 'Перевод';
                    $catLabel = 'Перевод → ' . ($tx->toAccount?->name ?? 'Удаленный счет');
                } else {
                    $typeLabel = $tx->type === 'income' ? 'Доход' : 'Расход';
                    $catLabel = $tx->category?->name ?? 'Без категории';
                }

                fputcsv($file, [
                    $tx->date->format('d.m.Y'),
                    $typeLabel,
                    $catLabel,
                    $tx->account->name,
                    number_format($tx->amount, 2, ',', ''),
                    $tx->description ?? '',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}