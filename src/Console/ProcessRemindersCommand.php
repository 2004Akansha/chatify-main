<?php

declare(strict_types=1);

namespace Chatify\Console;

use Chatify\Models\Reminder;
use Illuminate\Console\Command;
use Chatify\Console\ProcessRemindersCommand;

class ProcessRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'chatify:process-reminders';

    /**
     * The console command description.
     */
    protected $description = 'Process and send due reminders';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $reminders = Reminder::query()
            ->where('status', 'pending')
            ->where('remind_at', '<=', now())
            ->get();

        if ($reminders->isEmpty()) {
            $this->info('No due reminders found.');

            return self::SUCCESS;
        }

        foreach ($reminders as $reminder) {
            $this->info(
                "Processing reminder #{$reminder->id}: {$reminder->body}"
            );
        }

        return self::SUCCESS;
    }
}