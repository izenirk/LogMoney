<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Goal;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('settings.index', [
            'showTransfers' => (bool) $user->getSetting('show_transfers', false),
            'baseCurrency'  => $user->getSetting('base_currency', 'RUB'),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'show_transfers' => 'nullable|boolean',
            'base_currency'  => 'required|string|size:3',
        ]);

        $user = $request->user();
        $currentSettings = $user->settings ?? [];

        $user->settings = array_merge($currentSettings, [
            'show_transfers' => $request->boolean('show_transfers'),
            'base_currency'  => strtoupper($validated['base_currency']),
        ]);

        $user->save();

        return back()->with('success', 'Настройки сохранены');
    }

    public function exportJson(Request $request)
    {
        $user = $request->user();

        $payload = [
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'settings' => $user->settings ?? [],
            'accounts' => Account::where('user_id', $user->id)->get()->toArray(),
            'categories' => Category::where('user_id', $user->id)->get()->toArray(),
            'goals' => Goal::where('user_id', $user->id)->get()->toArray(),
            'recurring_transactions' => RecurringTransaction::where('user_id', $user->id)->get()->toArray(),
            'transactions' => Transaction::where('user_id', $user->id)->get()->toArray(),
        ];

        $filename = 'logmoney-backup-' . now()->format('Y-m-d_H-i-s') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function importJson(Request $request)
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ]);

        $raw = file_get_contents($request->file('backup_file')->getRealPath());
        $data = json_decode($raw, true);

        if (!is_array($data) || !isset($data['accounts'], $data['categories'], $data['transactions'])) {
            return back()->withErrors(['backup_file' => 'Некорректный формат JSON-бэкапа.']);
        }

        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            // Очищаем текущие данные пользователя в правильном порядке зависимостей
            Transaction::where('user_id', $user->id)->delete();
            RecurringTransaction::where('user_id', $user->id)->delete();
            Goal::where('user_id', $user->id)->delete();
            Category::where('user_id', $user->id)->delete();
            Account::where('user_id', $user->id)->delete();

            $accountMap = [];
            foreach ($data['accounts'] as $row) {
                $oldId = $row['id'] ?? null;
                $acc = Account::create([
                    'user_id' => $user->id,
                    'name' => $row['name'] ?? 'Счёт',
                    'balance' => $row['balance'] ?? 0,
                    'currency' => $row['currency'] ?? 'RUB',
                    'is_default' => (bool) ($row['is_default'] ?? false),
                ]);
                if ($oldId !== null) {
                    $accountMap[$oldId] = $acc->id;
                }
            }

            $categoryMap = [];
            foreach ($data['categories'] as $row) {
                $oldId = $row['id'] ?? null;
                $cat = Category::create([
                    'user_id' => $user->id,
                    'name' => $row['name'] ?? 'Категория',
                    'type' => $row['type'] ?? 'expense',
                    'color' => $row['color'] ?? '#3b82f6',
                    'monthly_limit' => $row['monthly_limit'] ?? null,
                ]);
                if ($oldId !== null) {
                    $categoryMap[$oldId] = $cat->id;
                }
            }

            foreach ($data['goals'] ?? [] as $row) {
                Goal::create([
                    'user_id' => $user->id,
                    'account_id' => isset($row['account_id']) ? ($accountMap[$row['account_id']] ?? null) : null,
                    'name' => $row['name'] ?? 'Цель',
                    'target_amount' => $row['target_amount'] ?? 0,
                    'current_amount' => $row['current_amount'] ?? 0,
                    'color' => $row['color'] ?? '#3b82f6',
                    'deadline' => $row['deadline'] ?? null,
                    'is_completed' => (bool) ($row['is_completed'] ?? false),
                ]);
            }

            foreach ($data['recurring_transactions'] ?? [] as $row) {
                RecurringTransaction::create([
                    'user_id' => $user->id,
                    'account_id' => $accountMap[$row['account_id']] ?? array_values($accountMap)[0] ?? null,
                    'to_account_id' => isset($row['to_account_id']) ? ($accountMap[$row['to_account_id']] ?? null) : null,
                    'category_id' => isset($row['category_id']) ? ($categoryMap[$row['category_id']] ?? null) : null,
                    'name' => $row['name'] ?? 'Платёж',
                    'type' => $row['type'] ?? 'expense',
                    'amount' => $row['amount'] ?? 0,
                    'interval' => $row['interval'] ?? 'monthly',
                    'next_run_date' => $row['next_run_date'] ?? now()->toDateString(),
                    'description' => $row['description'] ?? null,
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
            }

            foreach ($data['transactions'] as $row) {
                $accountId = $accountMap[$row['account_id']] ?? null;
                if (!$accountId) {
                    continue;
                }

                Transaction::create([
                    'user_id' => $user->id,
                    'account_id' => $accountId,
                    'to_account_id' => isset($row['to_account_id']) ? ($accountMap[$row['to_account_id']] ?? null) : null,
                    'category_id' => isset($row['category_id']) ? ($categoryMap[$row['category_id']] ?? null) : null,
                    'type' => $row['type'] ?? 'expense',
                    'amount' => $row['amount'] ?? 0,
                    'date' => $row['date'] ?? now()->toDateString(),
                    'description' => $row['description'] ?? null,
                ]);
            }

            if (isset($data['settings']) && is_array($data['settings'])) {
                $user->settings = $data['settings'];
                $user->save();
            }
        });

        return back()->with('success', 'Резервная копия восстановлена из JSON.');
    }
}