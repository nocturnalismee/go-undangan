import { animate as animeAnimate } from 'animejs/animation';
import { createScope } from 'animejs/scope';

type MotionRoot = HTMLElement | SVGElement;

type MotionContext = {
    root: MotionRoot;
    animate: typeof animeAnimate;
};

type MotionSetup = (context: MotionContext) => void | (() => void);

type MotionOptions = {
    disabled?: boolean;
};

/**
 * Create component-scoped Anime.js motion with reduced-motion and cleanup
 * behavior shared across dashboard and invitation UI.
 *
 * Call from a client lifecycle hook and return the result from that hook's
 * cleanup. The setup callback may also return cleanup for event listeners.
 */
export function createMotionScope(
    root: MotionRoot,
    setup: MotionSetup,
    options: MotionOptions = {},
): () => void {
    if (typeof window === 'undefined') {
        return () => undefined;
    }

    const scope = createScope({
        root,
        mediaQueries: {
            reducedMotion: '(prefers-reduced-motion: reduce)',
        },
    });

    scope.add((activeScope) => {
        if (
            !activeScope ||
            options.disabled ||
            activeScope.matches.reducedMotion
        ) {
            return;
        }

        const animate: typeof animeAnimate = (...args) =>
            activeScope.execute(() => animeAnimate(...args));

        return setup({ root, animate });
    });

    return () => scope.revert();
}
