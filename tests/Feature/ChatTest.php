<?php

use App\Ai\Agents\ChatAssistant;
use App\Data\ChatMessageData;
use App\Data\ChatMessagePartData;
use App\Http\Controllers\ChatController;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;

uses(RefreshDatabase::class);

test('guests are redirected from chat', function () {
    $this->get(route('chat.index', absolute: false))
        ->assertRedirect(route('login', absolute: false));
});

test('chat controller only declares resource methods', function () {
    $methods = collect((new ReflectionClass(ChatController::class))->getMethods())
        ->filter(fn (ReflectionMethod $method): bool => $method->class === ChatController::class)
        ->map(fn (ReflectionMethod $method): string => $method->getName())
        ->values()
        ->all();

    expect($methods)->toEqualCanonicalizing([
        'index',
        'show',
        'store',
        'update',
        'destroy',
    ]);
});

test('users can stream and persist a chat conversation', function () {
    ChatAssistant::fake(['Hello from the local assistant.']);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('chat.index', absolute: false))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('chat/Index', false));

    $response = $this->actingAs($user)->postJson(route('chat.store', absolute: false), chatPayload('Hello assistant.'));

    $response->assertOk()
        ->assertHeader('x-vercel-ai-ui-message-stream', 'v1')
        ->assertHeader('x-conversation-id');

    $conversationId = $response->headers->get('x-conversation-id');

    expect($conversationId)->toBeString();

    $response->streamedContent();

    ChatAssistant::assertPrompted('Hello assistant.');

    $conversation = Conversation::query()->findOrFail($conversationId);

    expect($conversation->participant_id)->toBe($user->id)
        ->and($conversation->messages()->pluck('content')->all())
        ->toBe(['Hello assistant.', 'Hello from the local assistant.']);

    $this->actingAs($user)
        ->get(route('chat.show', ['conversation' => $conversationId], absolute: false))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('chat/Show', false)
                ->where('conversation.id', $conversationId)
                ->where('messages.1.parts.0.text', 'Hello from the local assistant.')
        );
});

test('users can retry an earlier assistant response by branching from that turn', function () {
    ChatAssistant::fake(['Regenerated response.']);

    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Retry chat',
    ]);
    $userMessage = createChatMessage($user, $conversation, 'user', 'Explain Laravel queues.');
    $assistantMessage = createChatMessage($user, $conversation, 'assistant', 'Original response.');
    $laterUserMessage = createChatMessage($user, $conversation, 'user', 'Follow-up question.');
    $laterAssistantMessage = createChatMessage($user, $conversation, 'assistant', 'Follow-up response.');

    $response = $this->actingAs($user)->postJson(route('chat.store', absolute: false), [
        'conversationId' => $conversation->id,
        'trigger' => 'regenerate-message',
        'messageId' => $assistantMessage->id,
        'messages' => [[
            'id' => $userMessage->id,
            'role' => 'user',
            'parts' => [[
                'type' => 'text',
                'text' => 'Explain Laravel queues.',
            ]],
        ]],
    ]);

    $response->assertOk()
        ->assertHeader('x-vercel-ai-ui-message-stream', 'v1')
        ->assertHeader('x-conversation-id', $conversation->id);

    $response->streamedContent();

    ChatAssistant::assertPrompted('Explain Laravel queues.');

    expect($conversation->messages()
        ->orderBy('created_at')
        ->orderBy('id')
        ->pluck('content')
        ->all())->toBe([
            'Explain Laravel queues.',
            'Regenerated response.',
        ]);

    $this->assertModelMissing($userMessage);
    $this->assertModelMissing($assistantMessage);
    $this->assertModelMissing($laterUserMessage);
    $this->assertModelMissing($laterAssistantMessage);
});

test('users cannot retry another conversations message', function () {
    ChatAssistant::fake()->preventStrayPrompts();

    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Own chat',
    ]);
    $otherUser = User::factory()->create();
    $otherConversation = $otherUser->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Other chat',
    ]);
    $otherAssistantMessage = createChatMessage($otherUser, $otherConversation, 'assistant', 'Private response.');

    $this->actingAs($user)->postJson(route('chat.store', absolute: false), [
        'conversationId' => $conversation->id,
        'trigger' => 'regenerate-message',
        'messageId' => $otherAssistantMessage->id,
        'messages' => [[
            'id' => 'user-message',
            'role' => 'user',
            'parts' => [[
                'type' => 'text',
                'text' => 'Retry this.',
            ]],
        ]],
    ])->assertNotFound();

    ChatAssistant::assertNeverPrompted();
});

test('persisted tool calls are serialized as AI SDK UI message parts', function () {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Tool chat',
    ]);

    createChatMessage($user, $conversation, 'assistant', 'It is sunny in Tokyo.', [
        'tool_calls' => [[
            'id' => 'call_weather',
            'name' => 'weather',
            'arguments' => ['city' => 'Tokyo'],
            'result_id' => null,
            'reasoning_id' => null,
            'reasoning_summary' => null,
            'reasoning_encrypted_content' => null,
        ]],
        'tool_results' => [[
            'id' => 'call_weather',
            'name' => 'weather',
            'arguments' => ['city' => 'Tokyo'],
            'result' => ['temperature' => 24],
            'result_id' => null,
        ]],
    ]);

    $this->actingAs($user)
        ->get(route('chat.show', ['conversation' => $conversation->id], absolute: false))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('chat/Show', false)
                ->where('messages.0.parts.0.type', 'dynamic-tool')
                ->where('messages.0.parts.0.toolName', 'weather')
                ->where('messages.0.parts.0.toolCallId', 'call_weather')
                ->where('messages.0.parts.0.state', 'output-available')
                ->where('messages.0.parts.0.input.city', 'Tokyo')
                ->where('messages.0.parts.0.output.temperature', 24)
                ->where('messages.0.parts.1.type', 'text')
                ->where('messages.0.parts.1.text', 'It is sunny in Tokyo.')
        );
});

test('chat service returns typed message data objects', function () {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Typed chat',
    ]);

    createChatMessage($user, $conversation, 'assistant', 'It is sunny in Tokyo.', [
        'tool_calls' => [[
            'id' => 'call_weather',
            'name' => 'weather',
            'arguments' => ['city' => 'Tokyo'],
            'result_id' => null,
            'reasoning_id' => null,
            'reasoning_summary' => null,
            'reasoning_encrypted_content' => null,
        ]],
        'tool_results' => [[
            'id' => 'call_weather',
            'name' => 'weather',
            'arguments' => ['city' => 'Tokyo'],
            'result' => ['temperature' => 24],
            'result_id' => null,
        ]],
    ]);

    $message = (new ChatService())->messagesFor($conversation)->first();

    expect($message)->toBeInstanceOf(ChatMessageData::class)
        ->and($message->parts)->toHaveCount(2)
        ->and($message->parts[0])->toBeInstanceOf(ChatMessagePartData::class)
        ->and($message->parts[1])->toBeInstanceOf(ChatMessagePartData::class)
        ->and($message->toArray())->toMatchArray([
            'role' => 'assistant',
            'parts' => [[
                'type' => 'dynamic-tool',
                'toolName' => 'weather',
                'toolCallId' => 'call_weather',
                'state' => 'output-available',
                'input' => ['city' => 'Tokyo'],
                'output' => ['temperature' => 24],
            ], [
                'type' => 'text',
                'text' => 'It is sunny in Tokyo.',
            ]],
        ]);
});

test('users cannot view another users conversation', function () {
    $conversation = User::factory()->create()->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Private chat',
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('chat.show', ['conversation' => $conversation->id], absolute: false))
        ->assertNotFound();
});

test('users can rename their conversations', function () {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Original title',
    ]);

    $this->actingAs($user)
        ->patch(route('chat.update', ['conversation' => $conversation->id], absolute: false), [
            'title' => '  Renamed conversation  ',
        ], ['X-Inertia' => 'true'])
        ->assertRedirect()
        ->assertInertiaFlash('success_toast', 'Conversation renamed.');

    expect($conversation->refresh()->title)->toBe('Renamed conversation');
});

test('conversation titles must be non-empty and no longer than one hundred characters', function (string $title) {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Original title',
    ]);

    $this->actingAs($user)
        ->patchJson(route('chat.update', ['conversation' => $conversation->id], absolute: false), [
            'title' => $title,
        ], ['X-Inertia' => 'true'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');
})->with([
    'blank title' => '   ',
    'long title' => str_repeat('a', 101),
]);

test('users cannot rename or delete another users conversation', function () {
    $conversation = User::factory()->create()->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Private chat',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->patchJson(route('chat.update', ['conversation' => $conversation->id], absolute: false), [
            'title' => 'Attempted rename',
        ])
        ->assertNotFound();

    $this->actingAs($user)
        ->deleteJson(route('chat.destroy', ['conversation' => $conversation->id], absolute: false))
        ->assertNotFound();
});

test('users can delete their conversations and stored messages', function () {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Disposable chat',
    ]);
    $message = ConversationMessage::query()->create([
        'id' => (string) Str::uuid7(),
        'conversation_id' => $conversation->id,
        'participant_type' => $user->getMorphClass(),
        'participant_id' => $user->id,
        'agent' => ChatAssistant::class,
        'role' => 'user',
        'content' => 'Disposable message',
        'attachments' => [],
        'tool_calls' => [],
        'tool_results' => [],
        'usage' => [],
        'meta' => [],
    ]);

    $this->actingAs($user)
        ->delete(route('chat.destroy', ['conversation' => $conversation->id], absolute: false), [], ['X-Inertia' => 'true'])
        ->assertRedirect(route('chat.index', absolute: false))
        ->assertInertiaFlash('success_toast', 'Conversation deleted.');

    $this->assertModelMissing($conversation);
    $this->assertModelMissing($message);
});

test('chat messages require user text', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('chat.store', absolute: false), [
            'messages' => [[
                'id' => 'assistant-message',
                'role' => 'assistant',
                'parts' => [[
                    'type' => 'text',
                    'text' => 'Not a user message.',
                ]],
            ]],
        ])
        ->assertUnprocessable();
});

/**
 * @return array<string, array<int, array<string, mixed>>>
 */
function chatPayload(string $message): array
{
    return [
        'messages' => [[
            'id' => 'user-message',
            'role' => 'user',
            'parts' => [[
                'type' => 'text',
                'text' => $message,
            ]],
        ]],
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function createChatMessage(User $user, Conversation $conversation, string $role, string $content, array $attributes = []): ConversationMessage
{
    return ConversationMessage::query()->create([
        'id' => (string) Str::uuid7(),
        'conversation_id' => $conversation->id,
        'participant_type' => $user->getMorphClass(),
        'participant_id' => $user->id,
        'agent' => ChatAssistant::class,
        'role' => $role,
        'content' => $content,
        'attachments' => [],
        'tool_calls' => [],
        'tool_results' => [],
        'usage' => [],
        'meta' => [],
        ...$attributes,
    ]);
}
