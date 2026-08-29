<?php

declare(strict_types=1);

namespace Chatify\Workflows\Reminder;

use Chatify\Models\Message;
use Chatify\Models\Reminder;
use Chatify\Workflows\Contracts\Workflow;
use Chatify\Services\ReminderBotService;

class ReminderWorkflow implements Workflow
{
    public function __construct(
        private readonly ReminderParser $parser,
        private readonly ReminderBotService $reminderBotService,
    ) {
    }

    public function canHandle(Message $message): bool
    {
        $body = strtolower((string) $message->body);

        return str_contains($body, 'remind me');
    }

    public function handle(Message $message): void
    {
        logger()->info('Reminder workflow started', [
            'message_id' => $message->id,
        ]);

        $result = $this->parser->parse(
            (string) $message->body
        );

        /*
         * Invalid reminder request.
         */
        if (! $result['success']) {

            $this->reminderBotService->sendConfirmation(
                $message->conversation_id,
                '❌ '.$result['message']
            );

            return;
        }

        /*
         * Create reminder.
         */
        $reminder = Reminder::create([
            'user_id' => $message->user_id,
            'conversation_id' => $message->conversation_id,
            'source_message_id' => $message->id,
            'body' => $result['body'],
            'remind_at' => $result['remind_at'],
            'status' => 'pending',
        ]);

        logger()->info('Reminder created', [
            'reminder_id' => $reminder->id,
            'conversation_id' => $reminder->conversation_id,
            'remind_at' => $reminder->remind_at,
        ]);

        /*
         * Confirmation message.
         */
        $this->reminderBotService->sendConfirmation(
            $message->conversation_id,
            '✅ Reminder created. I will remind you at '
                .$reminder->remind_at->format('d M Y, h:i A')
        );
    }
}