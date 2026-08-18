---
paths:
  - 'resources/js/components/**'
---

# Components

## Centralize server flash rendering
Server-driven toasts are rendered centrally from resources/js/components/AppRoot.vue, and inline flash messages are rendered by FlashAlerts.vue. Page-level success callbacks may reset local UI state, but should not duplicate server mutation-success toasts.
