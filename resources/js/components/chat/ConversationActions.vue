<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui'
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { route } from '@/utils/route'

const props = withDefaults(defineProps<{
    conversation: App.Data.ConversationData
    display?: 'menu' | 'page'
}>(), {
    display: 'menu',
})

const renameModalOpen = ref(false)
const deleteModalOpen = ref(false)
const renameForm = useForm({
    title: '',
})
const deleteForm = useForm({})

const deleteDescription = computed(() => {
    return `Delete "${props.conversation.title}" permanently? This cannot be undone.`
})

const menuItems = computed<DropdownMenuItem[][]>(() => [[
    {
        label: 'Rename',
        icon: 'i-lucide-pencil',
        onSelect: openRename,
    },
], [
    {
        label: 'Delete',
        icon: 'i-lucide-trash-2',
        color: 'error',
        onSelect: openDelete,
    },
]])

function openRename(): void {
    renameForm.title = props.conversation.title
    renameForm.clearErrors()
    renameModalOpen.value = true
}

function openDelete(): void {
    deleteModalOpen.value = true
}

function renameConversation(): void {
    void renameForm.patch(route('chat.update', { conversation: props.conversation.id }), {
        onSuccess: () => {
            renameModalOpen.value = false
        },
    })
}

function deleteConversation(): void {
    void deleteForm.delete(route('chat.destroy', { conversation: props.conversation.id }), {
        onSuccess: () => {
            deleteModalOpen.value = false
        },
    })
}
</script>

<template>
    <UDropdownMenu
        :items="menuItems"
        :content="{ align: 'end' }"
        :ui="{ content: 'w-36' }"
    >
        <UButton
            icon="i-lucide-ellipsis"
            color="neutral"
            :variant="props.display === 'page' ? 'ghost' : 'soft'"
            :size="props.display === 'page' ? 'sm' : 'xs'"
            square
            aria-label="Conversation actions"
            :class="props.display === 'menu'
                ? 'transition-opacity md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100 md:data-[state=open]:opacity-100'
                : undefined"
            @click.stop
            @pointerdown.stop
        />
    </UDropdownMenu>

    <UModal
        v-model:open="renameModalOpen"
        title="Rename conversation"
        description="Choose a title that makes this conversation easy to find."
        :ui="{ footer: 'justify-end' }"
    >
        <template #body>
            <form
                id="rename-conversation-form"
                @submit.prevent="renameConversation"
            >
                <UFormField
                    name="title"
                    label="Title"
                    required
                    :error="renameForm.errors.title"
                >
                    <UInput
                        v-model="renameForm.title"
                        name="title"
                        autocomplete="off"
                        class="w-full"
                    />
                </UFormField>
            </form>
        </template>

        <template #footer>
            <UButton
                label="Cancel"
                color="neutral"
                variant="ghost"
                :disabled="renameForm.processing"
                @click="renameModalOpen = false"
            />
            <UButton
                type="submit"
                form="rename-conversation-form"
                label="Save"
                :loading="renameForm.processing"
                :disabled="renameForm.processing"
            />
        </template>
    </UModal>

    <UModal
        v-model:open="deleteModalOpen"
        title="Delete conversation"
        :description="deleteDescription"
        :ui="{ footer: 'justify-end' }"
    >
        <template #footer>
            <UButton
                label="Cancel"
                color="neutral"
                variant="ghost"
                :disabled="deleteForm.processing"
                @click="deleteModalOpen = false"
            />
            <UButton
                label="Delete"
                color="error"
                :loading="deleteForm.processing"
                :disabled="deleteForm.processing"
                @click="deleteConversation"
            />
        </template>
    </UModal>
</template>
