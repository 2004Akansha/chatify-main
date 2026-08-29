<?php

declare(strict_types=1);

namespace Chatify\Console;

use Chatify\Services\ReminderService;
use Illuminate\Console\Command;

class ProcessRemindersCommand extends Command
{
    protected $signature = 'chatify:process-reminders';

    protected $description = 'Process and send due reminders';

    public function __construct(
        private readonly ReminderService $reminderService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->reminderService
            ->processDueReminders();

        if ($result['total'] === 0) {
            $this->info('No due reminders found.');

            return self::SUCCESS;
        }

        $this->info(
            "Processed: {$result['processed']}, "
            . "Failed: {$result['failed']}"
        );

        return self::SUCCESS;
    }
}