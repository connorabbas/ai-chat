<script setup lang="ts">
import ChatInterface from '@/components/chat/ChatInterface.vue'
import AppLayout from '@/layouts/app/Index.vue'
</script>

<template>
    <AppLayout
        title="Chat"
        description="Chat with your configured local AI model."
    >
        <ChatInterface
            :conversation="null"
            :messages="[]"
        />
    </AppLayout>
</template>
