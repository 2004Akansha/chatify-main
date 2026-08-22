<?php

declare(strict_types=1);

namespace Chatify\Listeners;

use Chatify\Events\MessageSent;
use Chatify\Workflows\WorkflowBotService;
use Chatify\Workflows\WorkflowManager;
use Illuminate\Support\Facades\Log;

class ProcessMessageWorkflows
{
    public function __construct(
        private readonly WorkflowBotService $workflowBotService,
        private readonly WorkflowManager $workflowManager,
    ) {
    }

    public function handle(MessageSent $event): void
    {
        $message = $event->message;

        // We will replace SENDER_FIELD after checking your log.
        $senderId = $message->SENDER_FIELD;

        if ($this->workflowBotService->isWorkflowBot($senderId)) {
            Log::info('Workflow bot ignored', [
                'message_id' => $message->id,
                'sender_id' => $senderId,
            ]);

            return;
        }

        Log::info('Processing workflow message', [
            'message_id' => $message->id,
            'sender_id' => $senderId,
        ]);

        $this->workflowManager->process($message);
    }
}