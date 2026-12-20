<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
            'account_id'  => 'required|exists:accounts,id',
            'category_id' => 'required|exists:categories,id',
            'amount'      => 'required|numeric|min:0.01',
            'date'        => 'required|date',
            'description' => 'nullable|string|max:255',
            'receipt'     => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $account = Account::findOrFail($validated['account_id']);
        $category = Category::findOrFail($validated['category_id']);

        $validated['type'] = $category->type;
        unset($validated['receipt']);

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store(
                'receipts/' . $request->user()->id,
                'local'
            );
        }

        try {
            DB::transaction(function () use ($validated, $account) {
                Transaction::create($validated);

                if ($validated['type'] === 'income') {
                    $account->increment('balance', $validated['amount']);
                } else {
                    $account->decrement('balance', $validated['amount']);
                }
            });
        } catch (\Throwable $e) {
            if (!empty($validated['receipt_path'])) {
                Storage::disk('local')->delete($validated['receipt_path']);
            }
            throw $e;
        }

        return back()->with('success', 'Транзакция проведена');
    }


    public function update(Request $request, Transaction $transaction)
    {
        if ($transaction->type === 'transfer') {
            $validated = $request->validate([
                'account_id'     => 'required|exists:accounts,id',
                'category_id'    => 'required|exists:categories,id',
                'amount'         => 'required|numeric|min:0.01',
                'date'           => 'required|date',
                'description'    => 'nullable|string|max:255',
                'receipt'        => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'remove_receipt' => 'nullable|boolean',
            ]);

            $newAccount = Account::findOrFail($validated['account_id']);
            $newCategory = Category::findOrFail($validated['category_id']);
            $newType = $newCategory->type;

            $oldReceiptPath = $transaction->receipt_path;
            $newReceiptPath = $oldReceiptPath;

            if ($request->boolean('remove_receipt')) {
                $newReceiptPath = null;
            }

            if ($request->hasFile('receipt')) {
                $newReceiptPath = $request->file('receipt')->store(
                    'receipts/' . $request->user()->id,
                    'local'
                );
            }

            DB::transaction(function () use ($transaction, $validated, $newAccount, $newType, $newReceiptPath) {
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
                    'account_id'   => $newAccount->id,
                    'category_id'  => $validated['category_id'],
                    'type'         => $newType,
                    'amount'       => $validated['amount'],
                    'date'         => $validated['date'],
                    'description'  => $validated['description'] ?? null,
                    'receipt_path' => $newReceiptPath,
                ]);

                // Применяем новую сумму к актуальному балансу выбранного счета
                $freshNewAccount = $newAccount->fresh();
                if ($newType === 'income') {
                    $freshNewAccount->increment('balance', $validated['amount']);
                } else {
                    $freshNewAccount->decrement('balance', $validated['amount']);
                }
            });

            if ($oldReceiptPath && $oldReceiptPath !== $newReceiptPath) {
                Storage::disk('local')->delete($oldReceiptPath);
            }

            return back()->with('success', 'Операция обновлена, баланс пересчитан');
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
        $receiptPath = $transaction->receipt_path;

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

        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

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

    // Просмотр прикрепленного чека (только для владельца транзакции)
    public function receipt(Transaction $transaction)
    {
        if (!$transaction->receipt_path || !Storage::disk('local')->exists($transaction->receipt_path)) {
            abort(404, 'Чек не найден');
        }

        return Storage::disk('local')->response($transaction->receipt_path);
    }

    // Удаление прикрепленного чека без удаления операции
    public function destroyReceipt(Transaction $transaction)
    {
        if ($transaction->receipt_path) {
            Storage::disk('local')->delete($transaction->receipt_path);
            $transaction->update(['receipt_path' => null]);
        }

        return back()->with('success', 'Чек удален');
    }
}
