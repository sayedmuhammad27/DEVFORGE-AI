<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramService $telegram): JsonResponse
    {
        $configuredSecret = CompanySetting::getSecret('telegram_webhook_secret');
        $incomingSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if (! $configuredSecret || ! hash_equals($configuredSecret, $incomingSecret)) {
            return response()->json(['ok' => false, 'error' => 'Invalid webhook secret.'], 403);
        }

        $result = $telegram->handleIncomingUpdate($request->all(), true);

        return response()->json($result, 200);
    }
}
