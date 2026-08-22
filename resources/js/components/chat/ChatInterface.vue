<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { Markdown } from '@comark/vue'
import { useChat } from '@ai-sdk/vue'
import {
    DefaultChatTransport,
    getToolName,
    isReasoningUIPart,
    isTextUIPart,
    isToolUIPart,
    type DynamicToolUIPart,
    type ToolUIPart,
    type UIMessage,
} from 'ai'
import { isPartStreaming, isToolStreaming } from '@nuxt/ui/utils/ai'
import { ref } from 'vue'
import ChatMessageActions from '@/components/chat/ChatMessageActions.vue'
import { route } from '@/utils/route'

type AnyToolPart = DynamicToolUIPart | ToolUIPart

const props = defineProps<{
    conversation: App.Data.ConversationData | null
    messages: App.Data.ChatMessageData[]
}>()

const input = ref('')
const conversationId = ref(props.conversation?.id ?? null)
const responseConversationId = ref<string | null>(null)
const toast = useToast()

const transport = new DefaultChatTransport({
    api: route('chat.store'),
    body: () => ({
        conversationId: conversationId.value,
    }),
    headers: () => ({
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
    }),
    fetch: async (url, options) => {
        const response = await globalThis.fetch(url, options)
        const id = response.headers.get('X-Conversation-Id')

        if (id !== null) {
            responseConversationId.value = id
            conversationId.value = id
        }

        return response
    },
})

const { messages, status, error, sendMessage, stop, regenerate } = useChat(() => ({
    messages: props.messages,
    transport,
    onError(error) {
        toast.add({
            color: 'error',
            title: 'Chat unavailable',
            description: error.message,
            icon: 'i-lucide-circle-alert',
        })
    },
    onFinish({ isError }) {
        if (isError || responseConversationId.value === null) {
            return
        }

        router.get(route('chat.show', { conversation: responseConversationId.value }), {}, {
            only: ['conversation', 'chat', 'messages'],
            preserveScroll: true,
            preserveState: true,
            replace: true,
        })
    },
}))

function submit(): void {
    const message = input.value.trim()

    if (message === '' || status.value !== 'ready') {
        return
    }

    responseConversationId.value = null
    input.value = ''
    void sendMessage({ text: message })
}

function retryMessage(message: UIMessage): void {
    if (status.value !== 'ready') {
        return
    }

    responseConversationId.value = null
    void regenerate({ messageId: message.id })
}

function isMessageStreaming(message: UIMessage): boolean {
    return status.value !== 'ready' && messages.value.at(-1)?.id === message.id
}

function toolLabel(part: AnyToolPart): string {
    const name = formatToolName(getToolName(part))

    switch (part.state) {
    case 'output-available':
        return `Used ${name}`
    case 'output-denied':
        return `Skipped ${name}`
    case 'output-error':
        return `Failed ${name}`
    case 'approval-requested':
        return `Waiting to run ${name}`
    default:
        return `Running ${name}`
    }
}

function toolIcon(part: AnyToolPart): string {
    if (part.state === 'output-error') {
        return 'i-lucide-circle-alert'
    }

    if (part.state === 'output-denied') {
        return 'i-lucide-ban'
    }

    return 'i-lucide-wrench'
}

function toolInput(part: AnyToolPart): string | null {
    return 'input' in part && part.input !== undefined
        ? formatToolValue(part.input)
        : null
}

function toolOutput(part: AnyToolPart): string | null {
    return part.state === 'output-available'
        ? formatToolValue(part.output)
        : null
}

function toolError(part: AnyToolPart): string | null {
    return part.state === 'output-error' ? part.errorText : null
}

function toolHasDetails(part: AnyToolPart): boolean {
    return toolInput(part) !== null || toolOutput(part) !== null || toolError(part) !== null
}

function formatToolName(name: string): string {
    return name.replaceAll(/[-_]/g, ' ')
}

function formatToolValue(value: unknown): string {
    if (typeof value === 'string') {
        return value
    }

    return JSON.stringify(value, null, 2) ?? String(value)
}
</script>

<template>
    <UContainer class="flex flex-1 flex-col gap-4 pb-4 sm:gap-6 sm:pb-6">
        <div
            v-if="messages.length === 0 && status === 'ready'"
            class="flex flex-1 items-center justify-center px-6"
        >
            <div class="max-w-md space-y-3 text-center">
                <UIcon
                    name="i-lucide-sparkles"
                    class="text-primary mx-auto size-8"
                />
                <h1 class="text-highlighted text-xl font-semibold">
                    Start a conversation
                </h1>
                <p class="text-muted text-sm">
                    Ask anything. Your local model will remember this conversation.
                </p>
            </div>
        </div>

        <UChatMessages
            v-else
            :messages="messages"
            :status="status"
            should-auto-scroll
            :spacing-offset="200"
            class="flex-1 py-4 sm:py-6"
        >
            <template #content="{ message }">
                <template
                    v-for="(part, index) in message.parts"
                    :key="`${message.id}-${part.type}-${index}`"
                >
                    <UChatReasoning
                        v-if="isReasoningUIPart(part)"
                        :text="part.text"
                        :streaming="isPartStreaming(part)"
                        chevron="leading"
                        icon="i-lucide-brain"
                    >
                        <Suspense>
                            <Markdown
                                :value="part.text"
                                :streaming="isPartStreaming(part)"
                                class="*:first:mt-0 *:last:mb-0"
                            />

                            <template #fallback>
                                <p class="whitespace-pre-wrap">
                                    {{ part.text }}
                                </p>
                            </template>
                        </Suspense>
                    </UChatReasoning>

                    <UChatTool
                        v-else-if="isToolUIPart(part)"
                        :text="toolLabel(part)"
                        :streaming="isToolStreaming(part)"
                        :loading="isToolStreaming(part)"
                        :icon="toolIcon(part)"
                        :disabled="!toolHasDetails(part)"
                        variant="card"
                        chevron="leading"
                    >
                        <div class="space-y-3 text-sm">
                            <div
                                v-if="toolInput(part) !== null"
                                class="space-y-1.5"
                            >
                                <p class="text-muted font-medium">
                                    Input
                                </p>
                                <pre class="bg-elevated text-toned overflow-x-auto rounded-md p-3 text-xs whitespace-pre-wrap">{{ toolInput(part) }}</pre>
                            </div>

                            <div
                                v-if="toolOutput(part) !== null"
                                class="space-y-1.5"
                            >
                                <p class="text-muted font-medium">
                                    Output
                                </p>
                                <pre class="bg-elevated text-toned overflow-x-auto rounded-md p-3 text-xs whitespace-pre-wrap">{{ toolOutput(part) }}</pre>
                            </div>

                            <div
                                v-if="toolError(part) !== null"
                                class="space-y-1.5"
                            >
                                <p class="text-error font-medium">
                                    Error
                                </p>
                                <pre class="bg-error/10 text-error overflow-x-auto rounded-md p-3 text-xs whitespace-pre-wrap">{{ toolError(part) }}</pre>
                            </div>
                        </div>
                    </UChatTool>

                    <Suspense
                        v-else-if="isTextUIPart(part) && message.role === 'assistant'"
                    >
                        <Markdown
                            :value="part.text"
                            :streaming="isPartStreaming(part)"
                            class="*:first:mt-0 *:last:mb-0"
                        />

                        <template #fallback>
                            <p class="whitespace-pre-wrap">
                                {{ part.text }}
                            </p>
                        </template>
                    </Suspense>
                    <p
                        v-else-if="isTextUIPart(part)"
                        class="whitespace-pre-wrap"
                    >
                        {{ part.text }}
                    </p>
                </template>
            </template>

            <template #actions="{ message }">
                <ChatMessageActions
                    :message="message"
                    :streaming="isMessageStreaming(message)"
                    :busy="status !== 'ready'"
                    @retry="retryMessage"
                />
            </template>

            <template #indicator>
                <UChatShimmer text="Thinking..." />
            </template>
        </UChatMessages>

        <UChatPrompt
            v-model="input"
            :error="error"
            :disabled="status !== 'ready'"
            placeholder="Message your local assistant..."
            class="sticky bottom-4 z-10 sm:bottom-6"
            @submit="submit"
        >
            <UChatPromptSubmit
                :status="status"
                @stop="stop()"
                @reload="regenerate()"
            />
        </UChatPrompt>
    </UContainer>
</template>
