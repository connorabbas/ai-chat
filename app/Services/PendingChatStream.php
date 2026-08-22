<?php

namespace App\Services;

use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Responses\StreamableAgentResponse;

class PendingChatStream
{
    public function __construct(
        public readonly Conversation $conversation,
        public readonly StreamableAgentResponse $stream,
    ) {
    }
}
