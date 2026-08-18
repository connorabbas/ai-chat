---
paths:
  - 'app/Http/Middleware/**'
---

# Middleware

## Keep auth user Inertia types aligned
The shared Inertia auth.user prop is App\Data\UserData|null. Keep HandleInertiaRequests and the frontend Inertia type declarations aligned when the authenticated user payload changes.
