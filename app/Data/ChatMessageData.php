<?php

namespace App\Data;

use App\Enums\ChatMessageRole;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use LogicException;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[LiteralTypeScriptType('import("ai").UIMessage')]
class ChatMessageData extends Data
{
    /**
     * @param  array<int, ChatMessagePartData>  $parts
     */
    public function __construct(
        public string $id,
        public ChatMessageRole $role,
        public array $parts,
    ) {
    }

    public static function fromModel(ConversationMessage $message): self
    {
        return new self(
            id: self::messageId($message),
            role: self::roleFromModel($message),
            parts: self::messageParts($message),
        );
    }

    public static function roleFromModel(ConversationMessage $message): ChatMessageRole
    {
        $role = $message->getAttribute('role');

        if (! is_string($role)) {
            throw new LogicException('Conversation message roles must be strings.');
        }

        return ChatMessageRole::tryFrom($role)
            ?? throw new LogicException('Conversation message roles must be user or assistant.');
    }

    /**
     * Convert a persisted AI SDK conversation message back to UI message parts.
     *
     * @return array<int, ChatMessagePartData>
     */
    private static function messageParts(ConversationMessage $message): array
    {
        $parts = [];

        if (self::roleFromModel($message) === ChatMessageRole::Assistant) {
            $toolResults = self::toolResults($message);

            foreach (self::toolCalls($message) as $toolCall) {
                $parts[] = ChatMessagePartData::tool(
                    toolCall: $toolCall,
                    toolResult: self::toolResultFor($toolCall, $toolResults),
                );
            }
        }

        $content = self::messageContent($message);

        if ($content !== '' || $parts === []) {
            $parts[] = ChatMessagePartData::text($content);
        }

        return $parts;
    }

    /**
     * @return array<int, ToolCall>
     */
    private static function toolCalls(ConversationMessage $message): array
    {
        return array_map(
            fn (array $payload): ToolCall => self::toolCallFromPayload($payload),
            self::arrayListAttribute($message, 'tool_calls'),
        );
    }

    /**
     * @return array<int, ToolResult>
     */
    private static function toolResults(ConversationMessage $message): array
    {
        return array_map(
            fn (array $payload): ToolResult => self::toolResultFromPayload($payload),
            self::arrayListAttribute($message, 'tool_results'),
        );
    }

    /**
     * @param  array<int, ToolResult>  $toolResults
     */
    private static function toolResultFor(ToolCall $toolCall, array $toolResults): ?ToolResult
    {
        foreach ($toolResults as $toolResult) {
            if ($toolResult->id === $toolCall->id) {
                return $toolResult;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function arrayListAttribute(ConversationMessage $message, string $attribute): array
    {
        $value = $message->getAttribute($attribute);

        if (! is_array($value)) {
            throw new LogicException("Conversation message {$attribute} must be an array.");
        }

        $items = [];

        foreach (array_values($value) as $item) {
            if (! is_array($item)) {
                throw new LogicException("Conversation message {$attribute} entries must be arrays.");
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function toolCallFromPayload(array $payload): ToolCall
    {
        if (! is_string($payload['id'] ?? null)) {
            throw new LogicException('Tool call IDs must be strings.');
        }

        if (! is_string($payload['name'] ?? null)) {
            throw new LogicException('Tool call names must be strings.');
        }

        if (! is_array($payload['arguments'] ?? null)) {
            throw new LogicException('Tool call arguments must be an array.');
        }

        return ToolCall::fromArray($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function toolResultFromPayload(array $payload): ToolResult
    {
        if (! is_string($payload['id'] ?? null)) {
            throw new LogicException('Tool result IDs must be strings.');
        }

        if (! is_string($payload['name'] ?? null)) {
            throw new LogicException('Tool result names must be strings.');
        }

        if (! is_array($payload['arguments'] ?? null)) {
            throw new LogicException('Tool result arguments must be an array.');
        }

        if (! array_key_exists('result', $payload)) {
            throw new LogicException('Tool results must include a result value.');
        }

        return ToolResult::fromArray($payload);
    }

    private static function messageId(ConversationMessage $message): string
    {
        $id = $message->getKey();

        if (! is_string($id)) {
            throw new LogicException('Conversation message IDs must be strings.');
        }

        return $id;
    }

    private static function messageContent(ConversationMessage $message): string
    {
        $content = $message->getAttribute('content');

        if (! is_string($content)) {
            throw new LogicException('Conversation message content must be a string.');
        }

        return $content;
    }
}
