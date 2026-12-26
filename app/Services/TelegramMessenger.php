<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramMessenger
{
    public function send(string $chatId, string $text): bool
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        if (! $token || trim($chatId) === '' || trim($text) === '') {
            return false;
        }

        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => mb_substr($text, 0, 3900),
            ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function sendPhoto(string $chatId, string $absoluteImagePath, string $caption = ''): bool
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        if (! $token || trim($chatId) === '' || ! is_file($absoluteImagePath)) {
            return false;
        }

        try {
            $bytes = file_get_contents($absoluteImagePath);
            if ($bytes === false || $bytes === '') {
                return false;
            }

            $response = Http::timeout(25)
                ->attach('photo', $bytes, basename($absoluteImagePath))
                ->post("https://api.telegram.org/bot{$token}/sendPhoto", [
                    'chat_id' => $chatId,
                    'caption' => mb_substr($caption, 0, 1000),
                ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function resolveDirectorChatId(?string $override = null): ?string
    {
        $chatId = trim((string) ($override ?: CompanySetting::getValue('telegram_director_chat_id', '')));

        return $chatId !== '' ? $chatId : null;
    }
}
