# Public Blade rendering

Use `resources/views/layouts/public.blade.php` as the base for server-rendered invitation and public metadata pages. It provides document metadata, canonical/robots defaults, an accessible skip link, a semantic main region, and stack points for page-specific head/script content.

Public SSR pages load only `resources/css/public.css` through Vite. They do not load the authenticated Vue/Inertia application bundle. The CSS starts from the Go Undangan brand tokens and includes responsive media defaults, visible keyboard focus, and a reduced-motion fallback.

Pages must supply accurate title, description, canonical URL, language, and `noindex` policy for previews/drafts. Do not pass untrusted HTML into Blade raw-output directives. Invitation-specific structure, theme rendering, personalization, and lifecycle remain owned by the future `INV-*` slices.
