<script setup lang="ts">
import { useClipboard } from '@vueuse/core'
import type { UIMessage } from 'ai'
import { getTextFromMessage } from '@nuxt/ui/utils/ai'
import { ref } from 'vue'

const props = defineProps<{
    message: UIMessage
    streaming: boolean
    busy: boolean
}>()

const emit = defineEmits<{
    retry: [message: UIMessage]
}>()

const clipboard = useClipboard()
const copied = ref(false)

async function copy(): Promise<void> {
    await clipboard.copy(getTextFromMessage(props.message))

    copied.value = true

    setTimeout(() => {
        copied.value = false
    }, 2000)
}
</script>

<template>
    <template v-if="message.role === 'assistant' && !streaming">
        <UTooltip text="Copy response">
            <UButton
                size="sm"
                :color="copied ? 'primary' : 'neutral'"
                variant="ghost"
                :icon="copied ? 'i-lucide-copy-check' : 'i-lucide-copy'"
                aria-label="Copy response"
                @click="copy"
            />
        </UTooltip>

        <UTooltip text="Retry response">
            <UButton
                size="sm"
                color="neutral"
                variant="ghost"
                icon="i-lucide-rotate-cw"
                aria-label="Retry response"
                :disabled="busy"
                @click="emit('retry', message)"
            />
        </UTooltip>
    </template>
</template>
