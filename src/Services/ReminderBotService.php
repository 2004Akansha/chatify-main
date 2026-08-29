<?php

declare(strict_types=1);

namespace Chatify\Services;

use Chatify\Actions\Messages\SendMessage;
use Chatify\Models\Conversation;
use Chatify\Support\ChatifyModels;
use Illuminate\Database\Eloquent\Model;

class ReminderBotService
{
    public function __construct(
        private readonly ConversationService $conversationService,
        private readonly SendMessage $sendMessage,
    ) {
    }

    /**
     * Get the Reminder Bot user.
     */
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

    /**
     * Make sure the Reminder Bot is a member
     * of the conversation.
     */
    public function ensureParticipant(
        Conversation $conversation
    ): void {
        $bot = $this->getBot();

        $exists = $conversation
            ->participants()
            ->where('user_id', $bot->getKey())
            ->exists();

        if ($exists) {
            return;
        }

        /*
         * Reminder Bot must be a participant
         * before it can send a Chatify message.
         */
        if ($conversation->isGroup()) {
            $this->conversationService->addParticipants(
                $conversation,
                [(int) $bot->getKey()]
            );

            return;
        }

        throw new \RuntimeException(
            'Reminder Bot is not a participant in this conversation.'
        );
    }

    /**
     * Send a message from the Reminder Bot.
     */
    public function sendMessage(
        string $conversationId,
        string $text
    ): void {
        $conversationClass =
            ChatifyModels::conversationClass();

        $conversation = $conversationClass::query()
            ->findOrFail($conversationId);

        $bot = $this->getBot();

        $this->ensureParticipant($conversation);

        $this->sendMessage->handle(
            $conversation->fresh(),
            $bot,
            $text
        );
    }

    /**
     * Send reminder creation confirmation.
     */
    public function sendConfirmation(
        string $conversationId,
        string $text
    ): void {
        $this->sendMessage(
            $conversationId,
            $text
        );
    }

    /**
     * Send actual scheduled reminder.
     */
    public function sendReminder(
        string $conversationId,
        string $body
    ): void {
        $this->sendMessage(
            $conversationId,
            "⏰ Reminder: {$body}"
        );
    }
}