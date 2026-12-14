# Animation foundation

## Anime.js v4 and shared adapter

The frontend pins Anime.js `^4.5.0` in `rewrite/package.json` and the lockfile. The task explicitly targets v4; npm currently publishes v5.0.1 as `latest`, while the official changelog lists 4.5.0 as the latest v4 release. [npm package versions](https://www.npmjs.com/package/animejs?activeTab=versions) · [official changelog](https://animejs.com/changelog)

`rewrite/resources/js/lib/motion.ts` imports only `animate` from `animejs/animation` and `createScope` from `animejs/scope`. It exposes a root-scoped setup callback, disables motion for `prefers-reduced-motion: reduce` or an explicit static option, scopes animations created later through its `animate` wrapper, and returns cleanup via `scope.revert()`. Setup may return cleanup for its own event listeners. Anime.js documents module subpaths and batched scope reversion in [Module imports](https://animejs.com/documentation/getting-started/module-imports), [Scope](https://animejs.com/documentation/scope), and [Scope `revert()`](https://animejs.com/documentation/scope/scope-methods/revert).

Create the motion scope from a client lifecycle hook and return its cleanup from that hook. Do not create animations during SSR or outside the shared adapter.

## Motion lifecycle

`createMotionScope()` pauses unfinished animations while its root is outside the viewport or the document is hidden, resumes them when visible, and disconnects its observer/listener when reverted. `observeLazyDecorations()` calls a loader near the viewport and passes `static` when reduced motion is preferred or `IntersectionObserver` is unavailable. If the preference changes to reduced while decorations are pending, they are loaded in static mode. A loader may return cleanup, which runs in reverse order when the component unmounts. Existing reduced-motion scopes are reverted by Anime.js when the media query changes.

Keep decorative DOM content meaningful and visible without JavaScript. Use the lazy loader only for optional visual assets; do not gate invitation text, navigation, RSVP controls, or other interaction behind it. The helper returns cleanup so a component can disconnect it on unmount.

## Use CSS, WAAPI, or Anime.js

| Use | Good fit |
| --- | --- |
| CSS transitions/keyframes | Hover/focus feedback, simple entrance/reveal, and motion that should continue without JavaScript. Animate explicit properties, prefer `transform`/`opacity`, and include a reduced-motion fallback. |
| Web Animations API | A small one-off keyframe effect that needs play/pause/cancel controls without a multi-step timeline or Anime.js orchestration. |
| Anime.js adapter | Sequenced or staggered multi-element motion, timeline coordination, or interactive motion that needs a scoped lifecycle and cleanup. |

Keep interaction and content readable when motion is disabled. Avoid `transition: all`; use the smallest property set that expresses the change. Prefer CSS/WAAPI for work that should continue without Anime.js.

## Measured bundle impact

Before adding the dependency, the existing production build contained 38 JavaScript assets totaling 603,430 bytes (197,278 bytes when each file is gzipped independently). After `resources/js/public.ts` became the first entry importing the adapter, the production build contained 39 JavaScript assets totaling 640,958 bytes (212,553 bytes when each file is gzipped independently), including the `public-X7fuhL8f.js` entry at 37.08 kB (14.88 kB gzip). After the Purnama cover preset added the `createTimeline` module, the same 39 assets total 645,148 bytes (213,251 bytes gzipped independently), including the `public-K1sslKbU.js` entry at 41.27 kB (16.09 kB gzip): +4,190 bytes raw and +698 bytes gzip over the INV-13 entry. Anime.js is therefore intentionally present on public invitation pages only; the authenticated application bundle does not import the adapter. Measure again when another entry imports it. This measurement excludes CSS and HTTP transfer overhead.
