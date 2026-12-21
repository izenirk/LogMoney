<?php

namespace App\Console\Commands;

use App\Models\BankConnection;
use App\Services\BankSync\BankSyncService;
use Illuminate\Console\Command;

class SyncBankConnections extends Command
{
    protected $signature = 'banks:sync';
    protected $description = 'Синхронизация операций по активным банковским подключениям';

    public function handle(BankSyncService $syncService): int
    {
        $connections = BankConnection::withoutGlobalScope('user')
            ->where('is_active', true)
            ->where('provider', '!=', 'custom_webhook')
            ->get();

        foreach ($connections as $connection) {
            try {
                $count = $syncService->syncConnection($connection);
                $this->info("[{$connection->name}] Импортировано: {$count}");
            } catch (\Throwable $e) {
                $this->error("[{$connection->name}] Ошибка: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}