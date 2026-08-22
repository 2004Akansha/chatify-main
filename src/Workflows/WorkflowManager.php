<?php

declare(strict_types=1);

namespace Chatify\Workflows;

use Chatify\Models\Message;
use Chatify\Workflows\Contracts\Workflow;
use Chatify\Workflows\Reminder\ReminderWorkflow;

class WorkflowManager
{
    /**
     * @var array<int, Workflow>
     */
    private array $workflows;

    public function __construct(
        ReminderWorkflow $reminderWorkflow
    ) {
        $this->workflows = [
            $reminderWorkflow,
        ];
    }

    /**
     * Process an incoming chat message through
     * all registered workflows.
     */
    public function process(Message $message): void
    {
        foreach ($this->workflows as $workflow) {
            if ($workflow->canHandle($message)) {
                $workflow->handle($message);

                // Stop after the first matching workflow.
                return;
            }
        }
    }
}