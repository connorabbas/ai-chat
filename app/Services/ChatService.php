<?php

namespace App\Services;

use App\Ai\Agents\ChatAssistant;
use App\Data\ChatMessageData;
use App\Enums\ChatMessageRole;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;

class ChatService
{
    public function conversationFor(User $user, string $conversationId): Conversation
    {
        /** @var Conversation $conversation */
        $conversation = $user->conversations()->whereKey($conversationId)->firstOrFail();

        return $conversation;
    }

    /**
     * @return Collection<int, ChatMessageData>
     */
    public function messagesFor(Conversation $conversation): Collection
    {
        return $conversation->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'role', 'content', 'tool_calls', 'tool_results'])
            ->map(fn (ConversationMessage $message): ChatMessageData => ChatMessageData::fromModel($message));
    }

    public function stream(User $user, string $prompt, ?string $conversationId, ?string $regenerationMessageId = null): PendingChatStream
    {
        $conversation = is_string($conversationId)
            ? $this->conversationFor($user, $conversationId)
            : $user->conversations()->create([
                'id' => (string) Str::uuid7(),
                'title' => Str::limit($prompt, 100, preserveWords: true),
            ]);

        if (is_string($regenerationMessageId)) {
            $this->truncateConversationForRegeneration($conversation, $regenerationMessageId);
        }

        return new PendingChatStream(
            conversation: $conversation,
            stream: (new ChatAssistant())
                ->continue($conversation->id, as: $user)
                ->stream($prompt)
                ->usingVercelDataProtocol(),
        );
    }

    public function rename(User $user, string $conversationId, string $title): void
    {
        $this->conversationFor($user, $conversationId)->update([
            'title' => $title,
        ]);
    }

    public function delete(User $user, string $conversationId): void
    {
        $conversation = $this->conversationFor($user, $conversationId);

        $conversation->getConnection()->transaction(function () use ($conversation): void {
            $conversation->messages()->delete();
            $conversation->delete();
        });
    }

    private function truncateConversationForRegeneration(Conversation $conversation, string $messageId): void
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, ConversationMessage> $messages */
        $messages = $conversation->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'role']);

        $targetIndex = $messages->search(fn (ConversationMessage $message): bool => $message->id === $messageId);

        if ($targetIndex === false) {
            abort(404);
        }

        $target = $messages->get($targetIndex);

        if (! $target instanceof ConversationMessage || ChatMessageData::roleFromModel($target) !== ChatMessageRole::Assistant) {
            throw ValidationException::withMessages([
                'messageId' => 'Only assistant messages can be retried.',
            ]);
        }

        $deleteFromIndex = $targetIndex;

        for ($index = $targetIndex - 1; $index >= 0; $index--) {
            $message = $messages->get($index);

            if ($message instanceof ConversationMessage && ChatMessageData::roleFromModel($message) === ChatMessageRole::User) {
                $deleteFromIndex = $index;

                break;
            }
        }

        $idsToDelete = $messages->slice($deleteFromIndex)->pluck('id')->all();

        if ($idsToDelete === []) {
            return;
        }

        $conversation->messages()->whereKey($idsToDelete)->delete();
    }

}
