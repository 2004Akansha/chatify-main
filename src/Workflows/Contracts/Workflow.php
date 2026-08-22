<?php

declare(strict_types=1);

namespace Chatify\Workflows\Contracts;

use Chatify\Models\Message;

interface Workflow
{
    /**
     * Check whether this workflow can handle the message.
     */
    public function canHandle(Message $message): bool;

    /**
     * Process the message.
     */
    public function handle(Message $message): void;
}