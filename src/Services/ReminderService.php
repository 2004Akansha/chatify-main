<?php

declare(strict_types=1);

namespace Chatify\Services;

use Chatify\Models\Reminder;

final class ReminderService
{
    public function __construct(
        private readonly ReminderBotService $reminderBotService,
    ) {}

    public function processDueReminders(): array
    {
        $reminders = Reminder::query()
            ->where('status', 'pending')
            ->where('remind_at', '<=', now())
            ->orderBy('remind_at')
            ->get();

        $processed = 0;
        $failed = 0;

        foreach ($reminders as $reminder) {

            /*
             * Atomically claim this reminder.
             *
             * Only change it from pending to processing.
             */
            $claimed = Reminder::query()
                ->where('id', $reminder->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'processing',
                    'updated_at' => now(),
                ]);

            /*
             * Another request already processed
             * or claimed this reminder.
             */
            if ($claimed === 0) {
                continue;
            }

            try {

                /*
                 * Send the actual Chatify message.
                 */
                $this->reminderBotService->sendReminder(
                    $reminder->conversation_id,
                    $reminder->body
                );

                /*
                 * Message sent successfully.
                 */
                $reminder->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                $processed++;

            } catch (\Throwable $e) {

                /*
                 * Allow it to be retried later.
                 */
                $reminder->update([
                    'status' => 'pending',
                ]);

                $failed++;

                logger()->error(
                    'Reminder processing failed',
                    [
                        'reminder_id' => $reminder->id,
                        'error' => $e->getMessage(),
                    ]
                );
            }
        }

        return [
            'total' => $reminders->count(),
            'processed' => $processed,
            'failed' => $failed,
        ];
    }
}