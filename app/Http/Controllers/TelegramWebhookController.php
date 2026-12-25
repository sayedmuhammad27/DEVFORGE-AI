<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramService $telegram): JsonResponse
    {
        $configuredSecret = CompanySetting::getSecret('telegram_webhook_secret');
        $incomingSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if (! $configuredSecret || ! hash_equals($configuredSecret, $incomingSecret)) {
            return response()->json(['ok' => false, 'error' => 'Invalid webhook secret.'], 403);
        }

        try {
            $result = $telegram->handleIncomingUpdate($request->all(), true);

            return response()->json($result, 200);
        } catch (Throwable $e) {
            error_log('TG_WEBHOOK_ERR: '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine());

            $chatId = data_get($request->all(), 'message.chat.id') ?? data_get($request->all(), 'edited_message.chat.id');
            if ($chatId) {
                $telegram->sendReply(
                    (string) $chatId,
                    "Maaf, terjadi kendala server saat memproses pesan. Detail teknis tercatat di log server.\nSorry, a server error occurred while processing your message."
                );
            }

            // Return 200 so Telegram stops infinitely retrying a failing update.
            return response()->json(['ok' => false, 'status' => 'error'], 200);
        }
    }
}
