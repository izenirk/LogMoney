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
            'name' => ['required', 'string', 'max:255'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'current_amount' => ['nullable', 'numeric', 'min:0'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'color' => ['nullable', 'string', 'max:20'],
            'deadline' => ['nullable', 'date'],
        ]);

        if (!empty($validated['account_id'])) {
            Account::where('id', $validated['account_id'])->firstOrFail();
        }

        Goal::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'],
            'current_amount' => $validated['current_amount'] ?? 0,
            'account_id' => $validated['account_id'] ?? null,
            'color' => $validated['color'] ?? '#3b82f6',
            'deadline' => $validated['deadline'] ?? null,
            'is_completed' => false,
        ]);

        return back()->with('success', 'Цель создана.');
    }

    public function contribute(Request $request, Goal $goal)
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'direction' => ['required', 'in:deposit,withdraw'],
        ]);

        $account = Account::where('id', $validated['account_id'])->firstOrFail();
        $amount = (float) $validated['amount'];

        try {
            DB::transaction(function () use ($goal, $account, $amount, $validated) {
                $lockedGoal = Goal::where('id', $goal->id)->lockForUpdate()->firstOrFail();
                $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();

                if ($validated['direction'] === 'deposit') {
                    if ((float) $lockedAccount->balance < $amount) {
                        throw new \RuntimeException('Недостаточно средств на счёте.');
                    }

                    $lockedAccount->decrement('balance', $amount);
                    $lockedGoal->increment('current_amount', $amount);
                } else {
                    if ((float) $lockedGoal->current_amount < $amount) {
                        throw new \RuntimeException('Недостаточно средств в цели.');
                    }

                    $lockedGoal->decrement('current_amount', $amount);
                    $lockedAccount->increment('balance', $amount);
                }

                $lockedGoal->refresh();
                $lockedGoal->update([
                    'is_completed' => (float) $lockedGoal->current_amount >= (float) $lockedGoal->target_amount,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        $message = $validated['direction'] === 'deposit'
            ? 'Цель пополнена.'
            : 'Средства выведены с цели на счёт.';

        return back()->with('success', $message);
    }

    public function destroy(Goal $goal)
    {
        $deleted = false;

        DB::transaction(function () use ($goal, &$deleted) {
            $lockedGoal = Goal::where('id', $goal->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedGoal->current_amount > 0) {
                return;
            }

            $lockedGoal->delete();
            $deleted = true;
        });

        if (!$deleted) {
            return back()->withErrors([
                'goal' => 'Нельзя удалить цель, пока на ней есть средства. Сначала снимите остаток на счёт.',
            ]);
        }

        return back()->with('success', 'Цель удалена.');
    }
}
