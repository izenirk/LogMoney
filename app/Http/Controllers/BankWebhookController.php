<?php

namespace App\Http\Controllers;

use App\Models\BankConnection;
use App\Services\BankSync\BankSyncService;
use Illuminate\Http\Request;

class BankWebhookController extends Controller
{
    public function handle(Request $request, BankConnection $connection, BankSyncService $syncService)
    {
        $conn = BankConnection::withoutGlobalScope('user')->findOrFail($connection->id);
        $expectedToken = $conn->credentials['webhook_secret'] ?? '';
        $providedToken = $request->header('X-Webhook-Token') ?? $request->query('token') ?? $request->input('token');

        if (!$expectedToken || !hash_equals($expectedToken, (string) $providedToken)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        if (!$conn->is_active) {
            return response()->json(['ok' => false, 'error' => 'Connection disabled'], 403);
        }

        $rawText = (string) $request->input('text', '');
        $amount = $request->input('amount');
        $type = $request->input('type');
        $description = (string) $request->input('description', '');

        if ($rawText !== '' && $amount === null) {
            $parsed = $this->parseBankNotificationText($rawText);
            $amount = $parsed['amount'];
            $type = $parsed['type'];
            $description = $parsed['description'];
        }

        if (!$amount || (float) $amount <= 0) {
            return response()->json(['ok' => false, 'error' => 'Amount not detected'], 422);
        }

        $externalId = $request->input('external_id')
            ?: 'wh_' . sha1($conn->id . '|' . $amount . '|' . $description . '|' . now()->format('Y-m-d H:i'));

        $imported = $syncService->importSingleTransaction($conn, [
            'external_id' => $externalId,
            'type'        => $type === 'income' ? 'income' : 'expense',
            'amount'      => (float) $amount,
            'date'        => $request->input('date') ?? now()->toDateString(),
            'description' => $description ?: 'Автоимпорт (Push)',
        ]);

        $conn->update(['last_synced_at' => now(), 'last_error' => null]);

        return response()->json([
            'ok'       => true,
            'imported' => $imported,
        ]);
    }

    private function parseBankNotificationText(string $text): array
    {
        $lower = mb_strtolower($text);

        // 1. Отсеиваем сервисные уведомления без операций (коды подтверждения, реклама)
        if (preg_match('/(код подтверждения|никому не сообщайте|пароль для входа|одобрен кредит)/u', $lower)) {
            return ['type' => 'expense', 'amount' => 0.0, 'description' => ''];
        }

        // 2. Определяем направление: доход или расход
        $isIncome = preg_match('/(пополнение|зачисление|перевод от|поступил|возврат|кэшбэк|зарплата|\+\s*\d)/u', $lower) === 1;
        $type = $isIncome ? 'income' : 'expense';

        // 3. Отрезаем хвост с остатком ("Баланс...", "Доступно...", "Остаток..."), чтобы не спутать его с суммой покупки
        $clean = preg_replace('/(баланс|доступно|остаток)[:\s].*$/ui', '', $text);

        // 4. Ищем сумму (поддержка: 450р, 450 р., 1 250,50 ₽, 500 RUB, -300р, +1000р)
        $amount = 0.0;
        if (preg_match('/[+-]?\s*(\d{1,3}(?:[\s\x{00A0}]?\d{3})*(?:[.,]\d{1,2})?)\s*(?:₽|руб\.?|р\.?|rub|rur|\$|€)(?![a-zа-яё])/ui', $clean, $m)) {
            $numStr = preg_replace('/[\s\x{00A0}]/u', '', $m[1]);
            $numStr = str_replace(',', '.', $numStr);
            $amount = (float) $numStr;
        }

        // 5. Чистим описание от лишних технических префиксов
        $description = trim(preg_replace('/\s+/u', ' ', $clean));
        $description = mb_substr($description, 0, 200);

        return [
            'type'        => $type,
            'amount'      => $amount,
            'description' => $description,
        ];
    }
}
