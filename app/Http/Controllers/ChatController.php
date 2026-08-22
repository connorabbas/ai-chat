<?php

namespace App\Http\Controllers;

use App\Data\ConversationData;
use App\Http\Requests\ChatRequest;
use App\Http\Requests\SendChatMessageRequest;
use App\Http\Requests\UpdateChatRequest;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    public function index(): InertiaResponse
    {
        return Inertia::render('chat/Index');
    }

    public function show(ChatRequest $request, ChatService $chat, string $conversation): InertiaResponse
    {
        $selectedConversation = $chat->conversationFor($request->authenticatedUser(), $conversation);

        return Inertia::render('chat/Show', [
            'conversation' => ConversationData::from($selectedConversation),
            'messages' => $chat->messagesFor($selectedConversation),
        ]);
    }

    public function store(SendChatMessageRequest $request, ChatService $chat): Response
    {
        $pending = $chat->stream(
            user: $request->authenticatedUser(),
            prompt: $request->prompt(),
            conversationId: $request->conversationId(),
            regenerationMessageId: $request->regenerationMessageId(),
        );

        $response = $pending->stream->toResponse($request);

        $response->headers->set('X-Conversation-Id', $pending->conversation->id);

        return $response;
    }

    public function update(UpdateChatRequest $request, ChatService $chat, string $conversation): RedirectResponse
    {
        $chat->rename($request->authenticatedUser(), $conversation, $request->title());

        Inertia::flash('success_toast', __('Conversation renamed.'));

        return back();
    }

    public function destroy(ChatRequest $request, ChatService $chat, string $conversation): RedirectResponse
    {
        $chat->delete($request->authenticatedUser(), $conversation);

        Inertia::flash('success_toast', __('Conversation deleted.'));

        return to_route('chat.index');
    }
}
