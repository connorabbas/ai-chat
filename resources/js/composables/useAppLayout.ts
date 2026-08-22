import type { DropdownMenuItem, NavigationMenuItem } from '@nuxt/ui'
import { router, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { route } from '@/utils/route'

export type ConversationNavigationItem = NavigationMenuItem & {
    conversation: App.Data.ConversationData
}

export function useAppLayout() {
    const page = usePage()

    const currentPath = computed(() => page.url.split('?')[0])

    const currentRoute = computed(() => page.props.currentRouteName)

    const subPageNavItems = computed<NavigationMenuItem[] | undefined>(() => {
        return undefined
    })

    const appName = computed(() => page.props.config.appName)

    const user = computed(() => page.props.auth.user)

    const conversationItems = computed<ConversationNavigationItem[]>(() => {
        const activeConversationId = currentPath.value.match(/^\/chat\/([^/]+)$/)?.[1]

        return page.props.chat.conversations.map((conversation) => ({
            label: conversation.title,
            icon: 'i-lucide-message-square',
            to: route('chat.show', { conversation: conversation.id }),
            active: conversation.id === activeConversationId,
            conversation,
            tooltip: {
                text: conversation.title,
            },
        }))
    })

    const navMenuItems = computed<NavigationMenuItem[][]>(() => {
        return [
            [
                {
                    label: 'New Chat',
                    icon: 'i-lucide-square-pen',
                    to: route('chat.index'),
                    active: currentRoute.value === 'chat.index'
                },
                {
                    label: 'Home',
                    icon: 'i-lucide-house',
                    to: '/',
                    active: currentRoute.value === 'index'
                },
                {
                    label: 'Dashboard',
                    icon: 'i-lucide-layout-dashboard',
                    to: route('dashboard'),
                    active: currentRoute.value === 'dashboard'
                }
            ]
        ]
    })

    const userMenuItems = computed<DropdownMenuItem[][]>(() => {
        const items: DropdownMenuItem[][] = [[
            {
                label: 'Settings',
                icon: 'i-lucide-settings',
                to: route('profile.edit')
            }
        ]]

        items.push([
            {
                label: 'Log out',
                icon: 'i-lucide-log-out',
                onSelect: () => {
                    router.post(route('logout'))
                }
            }
        ])

        return items
    })

    return {
        currentRoute,
        currentPath,
        appName,
        subPageNavItems,
        navMenuItems,
        conversationItems,
        userMenuItems,
        user
    }
}
