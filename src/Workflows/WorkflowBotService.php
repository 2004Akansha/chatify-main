<?php

declare(strict_types=1);

namespace Chatify\Workflows;

class WorkflowBotService
{
    /**
     * Check whether the given user ID belongs to a workflow bot.
     */
    public function isWorkflowBot(int|string|null $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        $workflowBots = array_filter(
            config('chatify.workflow_bots', [])
        );

        return in_array(
            (string) $userId,
            array_map('strval', $workflowBots),
            true
        );
    }

    /**
     * Get the Reminder Bot user ID.
     */
    public function getReminderBotId(): int|string|null
    {
        return config('chatify.workflow_bots.reminder');
    }
}