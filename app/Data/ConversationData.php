<?php

namespace App\Data;

use Laravel\Ai\Models\Conversation;
use LogicException;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ConversationData extends Data
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }

    public static function fromModel(Conversation $conversation): self
    {
        $id = $conversation->getKey();
        $title = $conversation->getAttribute('title');

        if (! is_string($id) || ! is_string($title)) {
            throw new LogicException('Conversation identifiers and titles must be strings.');
        }

        return new self(
            id: $id,
            title: $title,
        );
    }
}
