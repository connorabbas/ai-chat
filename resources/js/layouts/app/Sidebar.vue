<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useAppLayout, type ConversationNavigationItem } from '@/composables/useAppLayout'
import { useSsrStorage } from '@/composables/useSsrStorage'
import LaravelLogo from '@/components/LaravelLogo.vue'
import FlashAlerts from '@/components/FlashAlerts.vue'
import ConversationActions from '@/components/chat/ConversationActions.vue'

const props = defineProps<{
    pageTitle?: string
    subPageNavItems?: NavigationMenuItem[]
}>()

const { subPageNavItems: defaultSubPageNavItems, navMenuItems, conversationItems, userMenuItems, user } = useAppLayout()

const pageTitle = computed(() => props.pageTitle ?? 'Application')
const resolvedSubPageNavItems = computed(() => props.subPageNavItems ?? defaultSubPageNavItems.value)

const sidebarCollapsed = useSsrStorage('sidebar-collapsed', false)

function isConversationNavigationItem(item: NavigationMenuItem): item is ConversationNavigationItem {
    return 'conversation' in item
}

</script>

<template>
    <UDashboardGroup unit="rem">
        <UDashboardSidebar
            id="default"
            v-model:collapsed="sidebarCollapsed"
            collapsible
            resizable
            class="bg-elevated/25"
            :ui="{ footer: 'lg:border-t lg:border-default' }"
        >
            <template #header="{ collapsed }">
                <div
                    class="flex w-full p-2"
                    :class="{ 'justify-center': collapsed }"
                >
                    <Link
                        href="/"
                        aria-label="Application logo"
                    >
                        <LaravelLogo
                            v-if="collapsed"
                            class="block h-6 lg:h-8 w-auto fill-current"
                        />
                        <div
                            v-else
                            class="flex gap-2 items-center"
                        >
                            <LaravelLogo class="block h-6 lg:h-8 w-auto fill-current" />
                            <div class="font-bold">
                                LaraChat
                            </div>
                        </div>
                    </Link>
                </div>
            </template>

            <template #default="{ collapsed }">
                <UNavigationMenu
                    :collapsed="collapsed"
                    :items="navMenuItems[0]"
                    orientation="vertical"
                    tooltip
                    popover
                />

                <p
                    v-if="!collapsed"
                    class="text-dimmed px-2 pt-2 text-xs font-medium"
                >
                    Conversations
                </p>

                <UNavigationMenu
                    v-if="conversationItems.length > 0"
                    :collapsed="collapsed"
                    :items="conversationItems"
                    orientation="vertical"
                    tooltip
                    class="min-h-0 flex-1 overflow-y-auto"
                >
                    <template #item-trailing="{ item }">
                        <ConversationActions
                            v-if="isConversationNavigationItem(item)"
                            :conversation="item.conversation"
                        />
                    </template>
                </UNavigationMenu>

                <p
                    v-else-if="!collapsed"
                    class="text-muted flex-1 px-2 text-sm"
                >
                    Your conversations will appear here.
                </p>
            </template>

            <template #footer="{ collapsed }">
                <UDropdownMenu
                    v-if="user"
                    :items="userMenuItems"
                    :content="{ align: 'center', collisionPadding: 12 }"
                    :ui="{ content: collapsed ? 'w-48' : 'w-(--reka-dropdown-menu-trigger-width)' }"
                >
                    <UTooltip
                        :disabled="!collapsed"
                        :content="{ side: 'right' }"
                        text="Account"
                    >
                        <UButton
                            class="data-[state=open]:bg-elevated"
                            color="neutral"
                            variant="ghost"
                            block
                            :label="collapsed ? undefined : user.name"
                            :icon="collapsed ? 'i-lucide-user' : undefined"
                            :trailing-icon="collapsed ? undefined : 'i-lucide-chevrons-up-down'"
                            :square="collapsed"
                            :ui="{ trailingIcon: 'text-dimmed' }"
                        />
                    </UTooltip>
                </UDropdownMenu>
            </template>
        </UDashboardSidebar>

        <UDashboardPanel :ui="{ body: 'py-0!' }">
            <template #header>
                <UDashboardNavbar :title="pageTitle">
                    <template #leading>
                        <UDashboardSidebarCollapse />
                    </template>
                    <template #right>
                        <slot name="actions" />
                    </template>
                </UDashboardNavbar>

                <UDashboardToolbar v-if="resolvedSubPageNavItems">
                    <div class="flex w-full flex-col gap-3 md:flex-row md:items-center">
                        <UNavigationMenu
                            v-if="resolvedSubPageNavItems"
                            :items="resolvedSubPageNavItems"
                            highlight
                            class="-mx-1 flex-1"
                        />
                    </div>
                </UDashboardToolbar>
            </template>

            <template #body>
                <FlashAlerts />

                <slot />
            </template>

            <template
                v-if="$slots.footer"
                #footer
            >
                <slot name="footer" />
            </template>
        </UDashboardPanel>
    </UDashboardGroup>
</template>
