---
paths:
  - 'resources/js/**'
  - 'resources/js/**/*.vue'
---

# Js

## Use generated route helper
Import route from @/utils/route in Vue and TypeScript files for named application routes. Do not rely on a global route helper or controller-provided route tables for normal frontend navigation. Regenerate the helper with php artisan typescript:transform after route signature changes; do not edit it directly.

## Use Nuxt UI component guidance
Activate the nuxt-ui skill and consult the Nuxt UI MCP Vue component docs before adding or changing UI. Prefer Nuxt UI catalog components for controls, overlays, tables, forms, navigation, and layout primitives. Custom composition, branding components, and semantic HTML are allowed when Nuxt UI does not provide the needed structure.

## Use Nuxt UI in regular Vue
This is a Laravel Inertia Vue application, not a Nuxt application. Use Nuxt UI components that work in regular Vue apps and reference the Vue component APIs from the Nuxt UI MCP docs rather than Nuxt-only app patterns.
