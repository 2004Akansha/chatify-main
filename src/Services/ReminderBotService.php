<?php

declare(strict_types=1);

namespace Chatify\Services;

use Illuminate\Database\Eloquent\Model;

class ReminderBotService
{
     public function getBot(): Model
    {
        $botId = config('services.reminder_bot.user_id');

        if (! $botId) {
            throw new \RuntimeException(
                'REMINDER_BOT_USER_ID is not configured.'
            );
        }

        $userModel = config('auth.providers.users.model');

        return $userModel::findOrFail($botId);
    }

    public function ensureParticipant(
        string $conversationId
    ): void {
        $bot = $this->getBot();

        // Use existing Chatify participant logic.
    }

    public function sendConfirmation(
        string $conversationId,
        string $text
    ): void {
        $bot = $this->getBot();

        $this->ensureParticipant($conversationId);

        // Use existing Chatify SendMessage action here.
    }
}