<?php

namespace App\Data;

use App\Enums\ChatMessagePartType;
use App\Enums\ChatToolState;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[LiteralTypeScriptType('import("ai").UIMessage["parts"][number]')]
class ChatMessagePartData extends Data
{
    /**
     * @param  array<array-key, mixed>|bool|float|int|string|null|Optional  $input
     * @param  array<array-key, mixed>|bool|float|int|string|null|Optional  $output
     */
    public function __construct(
        public ChatMessagePartType $type,
        public string|Optional $text = new Optional(),
        public string|Optional $toolName = new Optional(),
        public string|Optional $toolCallId = new Optional(),
        public ChatToolState|Optional $state = new Optional(),
        public array|bool|float|int|string|null|Optional $input = new Optional(),
        public array|bool|float|int|string|null|Optional $output = new Optional(),
        public ChatToolApprovalData|Optional $approval = new Optional(),
    ) {
    }

    public static function text(string $content): self
    {
        return new self(
            type: ChatMessagePartType::Text,
            text: $content,
        );
    }

    public static function tool(ToolCall $toolCall, ?ToolResult $toolResult): self
    {
        if ($toolResult?->denied === true) {
            return new self(
                type: ChatMessagePartType::DynamicTool,
                toolName: $toolCall->name,
                toolCallId: $toolCall->id,
                state: ChatToolState::OutputDenied,
                input: $toolCall->arguments,
                approval: new ChatToolApprovalData(
                    id: $toolCall->id,
                    approved: false,
                ),
            );
        }

        if ($toolResult instanceof ToolResult) {
            return new self(
                type: ChatMessagePartType::DynamicTool,
                toolName: $toolCall->name,
                toolCallId: $toolCall->id,
                state: ChatToolState::OutputAvailable,
                input: $toolCall->arguments,
                output: $toolResult->result,
            );
        }

        return new self(
            type: ChatMessagePartType::DynamicTool,
            toolName: $toolCall->name,
            toolCallId: $toolCall->id,
            state: ChatToolState::InputAvailable,
            input: $toolCall->arguments,
        );
    }
}
