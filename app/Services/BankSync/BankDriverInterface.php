<?php

namespace App\Services\BankSync;

use App\Models\BankConnection;
use Carbon\Carbon;

interface BankDriverInterface
{
    /**
     * Возвращает массив нормализованных операций:
     * [
     *   [
     *     'external_id' => 'tx_12345',
     *     'type'        => 'expense', // income | expense
     *     'amount'      => 1250.50,
     *     'date'        => '2026-12-21',
     *     'description' => 'Пятерочка',
     *     'mcc'         => '5411',
     *   ],
     * ]
     */
    public function fetchTransactions(BankConnection $connection, Carbon $from, Carbon $to): array;
}