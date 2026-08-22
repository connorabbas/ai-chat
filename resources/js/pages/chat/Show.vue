<script setup lang="ts">
import ConversationActions from '@/components/chat/ConversationActions.vue'
import ChatInterface from '@/components/chat/ChatInterface.vue'
import AppLayout from '@/layouts/app/Index.vue'

const props = defineProps<{
    conversation: App.Data.ConversationData
    messages: App.Data.ChatMessageData[]
}>()
</script>

<template>
    <AppLayout
        :title="props.conversation.title"
        description="Chat with your configured local AI model."
    >
        <template #actions>
            <ConversationActions
                :conversation="props.conversation"
                display="page"
            />
        </template>

        <ChatInterface
            :conversation="props.conversation"
            :messages="props.messages"
        />
    </AppLayout>
</template>
