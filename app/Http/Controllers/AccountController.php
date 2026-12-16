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
        ]);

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

    public function destroy(Account $account)
    {
        $account->delete();
        return back()->with('success', 'Счет удален');
    }
}
