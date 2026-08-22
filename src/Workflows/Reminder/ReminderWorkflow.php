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
        private ReminderParser $parser,
        private ReminderBotService $reminderBotService,
    ) {
    }

    /**
     * Check whether this message should trigger
     * the Reminder workflow.
     */
    public function canHandle(Message $message): bool
    {
        $body = strtolower((string) $message->body);

        return str_contains($body, 'remind me');
    }

    /**
     * Process the reminder message.
     */
    public function handle(Message $message): void
    {
        // Step 1: Log that the workflow has started.
        logger()->info('Reminder workflow started', [
            'message_id' => $message->id,
        ]);

        // Step 2: Parse the user's message.
        $result = $this->parser->parse(
            (string) $message->body
        );

        // Step 3: Log and stop if parsing failed.
        if (! $result['success']) {
            logger()->info('Reminder workflow failed', [
                'message_id' => $message->id,
                'reason' => $result['message'],
            ]);

            return;
        }

        // Step 4: Log the successfully parsed reminder.
        logger()->info('Reminder parsed', [
            'message_id' => $message->id,
            'body' => $result['body'],
            'remind_at' => $result['remind_at']->toDateTimeString(),
        ]);

        // Step 5: Create the reminder in the database.
        $reminder = Reminder::create([
            'user_id' => $message->user_id,
            'conversation_id' => $message->conversation_id,
            'source_message_id' => $message->id,
            'body' => $result['body'],
            'remind_at' => $result['remind_at'],
            'status' => 'pending',
        ]);

        // Step 6: Log successful database creation.
        logger()->info('Reminder created', [
            'reminder_id' => $reminder->id,
        ]);

        $this->reminderBotService->sendConfirmation(
            $message->conversation_id,
            "✅ Reminder created. I'll remind you at "
                . $reminder->remind_at->format('d M Y, h:i A')
        );
    }
}