<?php

namespace App\Services\BankSync\Drivers;

use App\Models\BankConnection;
use App\Services\BankSync\BankDriverInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class GenericJsonDriver implements BankDriverInterface
{
    public function fetchTransactions(BankConnection $connection, Carbon $from, Carbon $to): array
    {
        $creds = $connection->credentials ?? [];
        $endpoint = $creds['endpoint_url'] ?? null;
        $token = $creds['api_token'] ?? null;

        if (!$endpoint) {
            throw new \RuntimeException('Не указан URL эндпоинта.');
        }

        $request = Http::acceptJson()->timeout(15);
        if ($token) {
            $request->withToken($token);
        }

        $response = $request->get($endpoint, [
            'from' => $from->toDateString(),
            'to'   => $to->toDateString(),
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Ошибка внешнего API: HTTP ' . $response->status());
        }

        $items = $response->json('transactions') ?? $response->json() ?? [];
        $normalized = [];

        foreach ($items as $tx) {
            if (!is_array($tx) || empty($tx['amount'])) {
                continue;
            }

            $rawAmount = (float) $tx['amount'];
            $type = $tx['type'] ?? ($rawAmount >= 0 ? 'income' : 'expense');

            $normalized[] = [
                'external_id' => 'api_' . ($tx['id'] ?? md5(json_encode($tx))),
                'type'        => $type === 'income' ? 'income' : 'expense',
                'amount'      => abs($rawAmount),
                'date'        => Carbon::parse($tx['date'] ?? now())->toDateString(),
                'description' => mb_substr((string) ($tx['description'] ?? $tx['merchant'] ?? 'Банковская операция'), 0, 250),
                'mcc'         => $tx['mcc'] ?? null,
            ];
        }

        return $normalized;
    }
}