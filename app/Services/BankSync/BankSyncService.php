<?php

namespace App\Services\BankSync;

use App\Models\Account;
use App\Models\BankConnection;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BankSyncService
{
    /**
     * @param array<string, BankDriverInterface> $drivers
     */
    public function __construct(
        private CategoryMatcherService $categoryMatcher,
        private array $drivers = []
    ) {}

    public function syncConnection(BankConnection $connection, ?Carbon $from = null, ?Carbon $to = null): int
    {
        if (!$connection->is_active || $connection->provider === 'custom_webhook') {
            return 0;
        }

        $fromDate = $from ?? ($connection->last_synced_at ? $connection->last_synced_at->copy()->subDays(2) : Carbon::now()->subDays(14));
        $toDate = $to ?? Carbon::now();

        try {
            $driver = $this->resolveDriver($connection->provider);
            $rawTransactions = $driver->fetchTransactions($connection, $fromDate, $toDate);

            $importedCount = 0;
            foreach ($rawTransactions as $item) {
                if ($this->importSingleTransaction($connection, $item)) {
                    $importedCount++;
                }
            }

            $connection->update([
                'last_synced_at' => now(),
                'last_error'     => null,
            ]);

            return $importedCount;
        } catch (\Throwable $e) {
            $connection->update([
                'last_error' => mb_substr($e->getMessage(), 0, 250),
            ]);
            throw $e;
        }
    }

    public function importSingleTransaction(BankConnection $connection, array $item): bool
    {
        $externalId = $item['external_id'] ?? null;
        if (!$externalId) {
            return false;
        }

        $exists = Transaction::withoutGlobalScope('user')
            ->where('user_id', $connection->user_id)
            ->where('external_id', $externalId)
            ->exists();

        if ($exists) {
            return false;
        }

        $type = ($item['type'] ?? 'expense') === 'income' ? 'income' : 'expense';
        $amount = round((float) ($item['amount'] ?? 0), 2);
        if ($amount <= 0) {
            return false;
        }

        $description = trim((string) ($item['description'] ?? ''));
        $categoryId = $this->categoryMatcher->matchCategoryId(
            $connection->user_id,
            $type,
            $description,
            $item['mcc'] ?? null
        );

        if (!$categoryId) {
            return false;
        }

        DB::transaction(function () use ($connection, $externalId, $type, $amount, $item, $description, $categoryId) {
            $account = Account::withoutGlobalScope('user')
                ->where('id', $connection->account_id)
                ->lockForUpdate()
                ->firstOrFail();

            $tx = new Transaction([
                'account_id'         => $account->id,
                'bank_connection_id' => $connection->id,
                'category_id'        => $categoryId,
                'type'               => $type,
                'amount'             => $amount,
                'date'               => $item['date'] ?? now()->toDateString(),
                'description'        => $description ?: null,
                'external_id'        => $externalId,
            ]);
            $tx->user_id = $connection->user_id;
            $tx->save();

            if ($type === 'income') {
                $account->increment('balance', $amount);
            } else {
                $account->decrement('balance', $amount);
            }
        });

        return true;
    }

    private function resolveDriver(string $provider): BankDriverInterface
    {
        if (!isset($this->drivers[$provider])) {
            throw new \RuntimeException("Неизвестный драйвер банка: {$provider}");
        }

        return $this->drivers[$provider];
    }
}