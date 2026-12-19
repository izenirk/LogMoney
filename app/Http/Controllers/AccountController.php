<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::all();
        return view('accounts.index', compact('accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'balance' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'is_default' => 'nullable|boolean',
        ]);

        // Если это первый счет пользователя или отмечена галочка "по умолчанию"
        $hasAccounts = Account::exists();
        $isDefault = !$hasAccounts || $request->boolean('is_default');

        if ($isDefault) {
            Account::query()->update(['is_default' => false]);
        }

        $validated['is_default'] = $isDefault;

        // user_id подставится автоматически через трейт BelongsToUser
        Account::create($validated);

        return back()->with('success', 'Счет успешно создан');
    }

    public function update(Request $request, Account $account)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'balance' => 'required|numeric',
        ]);

        $account->update($validated);

        return back()->with('success', 'Счет обновлен');
    }

    public function setDefault(Account $account)
    {
        Account::query()->update(['is_default' => false]);
        $account->update(['is_default' => true]);

        return back()->with('success', "Счет «{$account->name}» выбран по умолчанию");
    }

    public function destroy(Account $account)
    {
        $wasDefault = $account->is_default;
        $account->delete();

        // Если удалили счет по умолчанию, назначаем первый оставшийся
        if ($wasDefault) {
            $nextAccount = Account::first();
            if ($nextAccount) {
                $nextAccount->update(['is_default' => true]);
            }
        }

        return back()->with('success', 'Счет удален');
    }
}
