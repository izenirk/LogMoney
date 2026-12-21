<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BankConnection;
use App\Services\BankSync\BankSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BankConnectionController extends Controller
{
    public function index()
    {
        $connections = BankConnection::with('account')->latest()->get();
        $accounts = Account::orderByDesc('is_default')->orderBy('id')->get();

        return view('bank-connections.index', compact('connections', 'accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'account_id'      => 'required|exists:accounts,id',
            'provider'        => 'required|in:custom_webhook,generic_json',
            'api_token'       => 'nullable|string|max:2000',
            'endpoint_url'    => 'nullable|url|max:500',
        ]);

        $credentials = [
            'webhook_secret' => Str::random(40),
            'api_token'      => $validated['api_token'] ?? null,
            'endpoint_url'   => $validated['endpoint_url'] ?? null,
        ];

        BankConnection::create([
            'account_id'  => $validated['account_id'],
            'name'        => $validated['name'],
            'provider'    => $validated['provider'],
            'credentials' => $credentials,
            'is_active'   => true,
        ]);

        return back()->with('success', 'Подключение к банку создано');
    }

    public function sync(BankConnection $bankConnection, BankSyncService $syncService)
    {
        try {
            $count = $syncService->syncConnection($bankConnection);
            return back()->with('success', "Синхронизация завершена. Новых операций: {$count}");
        } catch (\Throwable $e) {
            return back()->withErrors(['sync' => 'Ошибка синхронизации: ' . $e->getMessage()]);
        }
    }

    public function toggle(BankConnection $bankConnection)
    {
        $bankConnection->update(['is_active' => !$bankConnection->is_active]);
        return back()->with('success', 'Статус подключения обновлен');
    }

    public function destroy(BankConnection $bankConnection)
    {
        $bankConnection->delete();
        return back()->with('success', 'Подключение удалено');
    }
}