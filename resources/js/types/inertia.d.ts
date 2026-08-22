export type FlashProps = Partial<Record<`${string}_alert` | `${string}_toast`, string | null>>

export interface AuthProps {
    user: App.Data.UserData | null
}

export interface ConfigProps {
    appName: string
    timezone: string
}

export interface ChatProps {
    conversations: App.Data.ConversationData[]
}

export type SharedPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: AuthProps
    chat: ChatProps
    config: ConfigProps
    currentRouteName: string | null
    queryParams: Record<string, string | string[]>
}
