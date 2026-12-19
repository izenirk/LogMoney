<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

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
}