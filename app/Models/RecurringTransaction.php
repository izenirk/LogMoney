<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RecurringTransaction extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'account_id',
        'to_account_id',
        'category_id',
        'type',
        'name',
        'amount',
        'frequency',
        'next_run_date',
        'auto_create',
        'is_active',
        'description',
    ];

    protected $casts = [
        'next_run_date' => 'date',
        'auto_create'   => 'boolean',
        'is_active'     => 'boolean',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getFrequencyLabelAttribute(): string
    {
        return match ($this->frequency) {
            'daily'     => 'Ежедневно',
            'weekly'    => 'Еженедельно',
            'biweekly'  => 'Раз в 2 недели',
            'quarterly' => 'Ежеквартально',
            'yearly'    => 'Ежегодно',
            default     => 'Ежемесячно',
        };
    }

    /**
     * Вычислить следующую дату запуска от опорной даты
     */
    public function calculateNextDate(?Carbon $fromDate = null): Carbon
    {
        $base = ($fromDate ?? $this->next_run_date)->copy();

        return match ($this->frequency) {
            'daily'     => $base->addDay(),
            'weekly'    => $base->addWeek(),
            'biweekly'  => $base->addWeeks(2),
            'quarterly' => $base->addMonthsNoOverflow(3),
            'yearly'    => $base->addYear(),
            default     => $base->addMonthNoOverflow(),
        };
    }

    /**
     * Пропустить ближайший платеж и сдвинуть дату на следующий период
     */
    public function skipNextRun(): void
    {
        $today = Carbon::today();
        $nextDate = $this->calculateNextDate($this->next_run_date);

        if ($nextDate->lte($today)) {
            $nextDate = $this->calculateNextDate($today);
        }

        $this->update(['next_run_date' => $nextDate->toDateString()]);
    }

    /**
     * Провести операцию по шаблону, обновить балансы и сдвинуть дату
     */
    public function execute(?Carbon $executionDate = null): Transaction
    {
        $date = $executionDate ?? Carbon::today();

        return DB::transaction(function () use ($date) {
            $account = $this->account;

            if ($this->type === 'transfer') {
                $toAccount = $this->toAccount;

                $transaction = new Transaction([
                    'account_id'    => $account->id,
                    'to_account_id' => $toAccount?->id,
                    'category_id'   => null,
                    'type'          => 'transfer',
                    'amount'        => $this->amount,
                    'date'          => $date->toDateString(),
                    'description'   => $this->description ?: $this->name,
                ]);
                $transaction->user_id = $this->user_id;
                $transaction->save();

                $account->decrement('balance', $this->amount);
                if ($toAccount) {
                    $toAccount->increment('balance', $this->amount);
                }
            } else {
                $category = $this->category;
                $actualType = $category ? $category->type : $this->type;

                $transaction = new Transaction([
                    'account_id'  => $account->id,
                    'category_id' => $category?->id,
                    'type'        => $actualType,
                    'amount'      => $this->amount,
                    'date'        => $date->toDateString(),
                    'description' => $this->description ?: $this->name,
                ]);
                $transaction->user_id = $this->user_id;
                $transaction->save();

                if ($actualType === 'income') {
                    $account->increment('balance', $this->amount);
                } else {
                    $account->decrement('balance', $this->amount);
                }
            }

            // Сдвигаем дату следующего запуска
            $nextDate = $this->calculateNextDate($this->next_run_date);
            if ($nextDate->lte($date)) {
                $nextDate = $this->calculateNextDate($date);
            }

            $this->update(['next_run_date' => $nextDate->toDateString()]);

            return $transaction;
        });
    }
}