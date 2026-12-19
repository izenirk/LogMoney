<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Goal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoalController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'target_amount' => 'required|numeric|min:1',
            'current_amount' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|exists:accounts,id',
            'color' => 'nullable|string|max:7',
            'deadline' => 'nullable|date',
        ]);

        $current = (float) ($validated['current_amount'] ?? 0);
        $target = (float) $validated['target_amount'];

        Goal::create([
            'name' => $validated['name'],
            'target_amount' => $target,
            'current_amount' => $current,
            'account_id' => $validated['account_id'] ?? null,
            'color' => $validated['color'] ?? '#10b981',
            'deadline' => $validated['deadline'] ?? null,
            'is_completed' => $current >= $target,
        ]);

        return back()->with('success', 'Финансовая цель создана.');
    }

    public function contribute(Request $request, Goal $goal)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'account_id' => 'nullable|exists:accounts,id',
            'direction' => 'required|in:add,withdraw',
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($goal, $validated, $amount) {
            if ($validated['direction'] === 'add') {
                $goal->current_amount = (float) $goal->current_amount + $amount;

                if (!empty($validated['account_id'])) {
                    $account = Account::find($validated['account_id']);
                    if ($account) {
                        $account->decrement('balance', $amount);
                    }
                }
            } else {
                $withdraw = min($amount, (float) $goal->current_amount);
                $goal->current_amount = (float) $goal->current_amount - $withdraw;

                if (!empty($validated['account_id'])) {
                    $account = Account::find($validated['account_id']);
                    if ($account) {
                        $account->increment('balance', $withdraw);
                    }
                }
            }

            $goal->is_completed = (float) $goal->current_amount >= (float) $goal->target_amount;
            $goal->save();
        });

        return back()->with('success', 'Цель обновлена.');
    }

    public function destroy(Goal $goal)
    {
        $goal->delete();

        return back()->with('success', 'Цель удалена.');
    }
}