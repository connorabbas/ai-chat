<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class SendChatMessageRequest extends AuthenticatedFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'conversationId' => ['nullable', 'uuid'],
            'trigger' => ['nullable', Rule::in(['submit-message', 'regenerate-message'])],
            'messageId' => ['required_if:trigger,regenerate-message', 'nullable', 'uuid'],
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.id' => ['required', 'string', 'max:255'],
            'messages.*.role' => ['required', Rule::in(['user', 'assistant', 'system'])],
            'messages.*.parts' => ['required', 'array', 'min:1'],
            'messages.*.parts.*.type' => ['required', 'string', 'max:100'],
            'messages.*.parts.*.text' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Configure the validator after the base rules have been applied.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->hasUserText()) {
                return;
            }

            $validator->errors()->add('messages', 'A chat message is required.');
        }];
    }

    public function conversationId(): ?string
    {
        $conversationId = $this->validated('conversationId');

        return is_string($conversationId) ? $conversationId : null;
    }

    public function prompt(): string
    {
        /** @var array<int, array<string, mixed>> $messages */
        $messages = $this->validated('messages');

        foreach (array_reverse($messages) as $message) {
            if (($message['role'] ?? null) !== 'user' || ! is_array($message['parts'] ?? null)) {
                continue;
            }

            foreach ($message['parts'] as $part) {
                if (($part['type'] ?? null) !== 'text' || ! is_string($part['text'] ?? null)) {
                    continue;
                }

                $prompt = trim($part['text']);

                if ($prompt !== '') {
                    return $prompt;
                }
            }
        }

        throw ValidationException::withMessages([
            'messages' => 'A chat message is required.',
        ]);
    }

    public function regenerationMessageId(): ?string
    {
        if ($this->validated('trigger') !== 'regenerate-message') {
            return null;
        }

        $messageId = $this->validated('messageId');

        return is_string($messageId) ? $messageId : null;
    }

    private function hasUserText(): bool
    {
        $messages = $this->input('messages');

        if (! is_array($messages)) {
            return false;
        }

        foreach (array_reverse($messages) as $message) {
            if (! is_array($message) || ($message['role'] ?? null) !== 'user' || ! is_array($message['parts'] ?? null)) {
                continue;
            }

            foreach ($message['parts'] as $part) {
                if (is_array($part) && ($part['type'] ?? null) === 'text' && filled($part['text'] ?? null)) {
                    return true;
                }
            }
        }

        return false;
    }
}
