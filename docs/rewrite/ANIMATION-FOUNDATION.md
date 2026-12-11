# Animation foundation

## Anime.js v4 and shared adapter

The frontend pins Anime.js `^4.5.0` in `rewrite/package.json` and the lockfile. The task explicitly targets v4; npm currently publishes v5.0.1 as `latest`, while the official changelog lists 4.5.0 as the latest v4 release. [npm package versions](https://www.npmjs.com/package/animejs?activeTab=versions) · [official changelog](https://animejs.com/changelog)

`rewrite/resources/js/lib/motion.ts` imports only `animate` from `animejs/animation` and `createScope` from `animejs/scope`. It exposes a root-scoped setup callback, disables motion for `prefers-reduced-motion: reduce` or an explicit static option, scopes animations created later through its `animate` wrapper, and returns cleanup via `scope.revert()`. Setup may return cleanup for its own event listeners. Anime.js documents module subpaths and batched scope reversion in [Module imports](https://animejs.com/documentation/getting-started/module-imports), [Scope](https://animejs.com/documentation/scope), and [Scope `revert()`](https://animejs.com/documentation/scope/scope-methods/revert).

Create the motion scope from a client lifecycle hook and return its cleanup from that hook. Do not create animations during SSR or outside the shared adapter. Off-screen pausing and lazy decoration loading are covered separately by BASE-14.

## Use CSS, WAAPI, or Anime.js

| Use | Good fit |
| --- | --- |
| CSS transitions/keyframes | Hover/focus feedback, simple entrance/reveal, and motion that should continue without JavaScript. Animate explicit properties, prefer `transform`/`opacity`, and include a reduced-motion fallback. |
| Web Animations API | A small one-off keyframe effect that needs play/pause/cancel controls without a multi-step timeline or Anime.js orchestration. |
| Anime.js adapter | Sequenced or staggered multi-element motion, timeline coordination, or interactive motion that needs a scoped lifecycle and cleanup. |

Keep interaction and content readable when motion is disabled. Avoid `transition: all`; use the smallest property set that expresses the change. Defer scroll-linked timelines and decoration lifecycle work to BASE-14.

## Measured bundle impact

Before adding the dependency, the existing production build contained 38 JavaScript assets totaling 603,430 bytes (197,278 bytes when each file is gzipped independently). After adding the dependency and adapter, the production build remained at 38 JavaScript assets with the same byte totals; no Anime.js chunk was emitted. The adapter is not imported by an entry point yet, so tree-shaking keeps the package out of current production bundles. Measure again when the first theme/dashboard animation imports the adapter. This measurement excludes CSS and HTTP transfer overhead.
