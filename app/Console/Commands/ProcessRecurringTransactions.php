<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessRecurringTransactions extends Command
{
    protected $signature = 'transactions:process-recurring';
    protected $description = 'Автоматическое проведение активных регулярных платежей и переводов';

    public function handle(): int
    {
        $today = Carbon::today();

        $dueItems = RecurringTransaction::with(['account', 'toAccount', 'category'])
            ->where('is_active', true)
            ->where('auto_create', true)
            ->whereDate('next_run_date', '<=', $today->toDateString())
            ->get();

        $count = 0;
        foreach ($dueItems as $item) {
            if (!$item->account || ($item->type !== 'transfer' && !$item->category)) {
                continue;
            }
            $item->execute($today);
            $count++;
        }

        $this->info("Проведено регулярных операций: {$count}");
        return self::SUCCESS;
    }
}