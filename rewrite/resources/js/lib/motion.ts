import { animate as animeAnimate, type JSAnimation } from 'animejs/animation';
import { createScope } from 'animejs/scope';
import { createTimeline as animeCreateTimeline } from 'animejs/timeline';

type MotionRoot = HTMLElement | SVGElement;

export type MotionContext = {
    root: MotionRoot;
    animate: typeof animeAnimate;
    timeline: typeof animeCreateTimeline;
};

type MotionPlayback = JSAnimation | ReturnType<typeof animeCreateTimeline>;

const rootIsVisible = (root: MotionRoot): boolean => {
    const rect = root.getBoundingClientRect();

    return (
        rect.bottom > 0 &&
        rect.right > 0 &&
        rect.top < window.innerHeight &&
        rect.left < window.innerWidth
    );
};

type MotionSetup = (context: MotionContext) => void | (() => void);

type MotionOptions = {
    disabled?: boolean;
    rootMargin?: string;
};

type DecorationMode = 'motion' | 'static';
type DecorationLoader = (
    element: Element,
    mode: DecorationMode,
) => void | (() => void);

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

    const animations = new Set<MotionPlayback>();
    let isInView = false;
    let pageIsVisible = !document.hidden;

    const registerPlayback = <T extends MotionPlayback>(playback: T): T => {
        animations.add(playback);
        void playback.then(() => animations.delete(playback));

        if (!isInView || !pageIsVisible) {
            playback.pause();
        }

        return playback;
    };

    const syncPlayback = () => {
        for (const animation of animations) {
            if (!isInView || !pageIsVisible) {
                animation.pause();
            } else if (!animation.completed) {
                animation.play();
            }
        }
    };

    const onVisibilityChange = () => {
        pageIsVisible = !document.hidden;
        syncPlayback();
    };

    document.addEventListener('visibilitychange', onVisibilityChange);

    const observer =
        'IntersectionObserver' in window
            ? new IntersectionObserver(
                  (entries) => {
                      const entry = entries.find(
                          (candidate) => candidate.target === root,
                      );
                      isInView = entry?.isIntersecting ?? false;
                      syncPlayback();
                  },
                  { rootMargin: options.rootMargin ?? '0px' },
              )
            : undefined;

    if (observer) {
        observer.observe(root);
        isInView = rootIsVisible(root);
    } else {
        isInView = true;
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

        const animate: typeof animeAnimate = (...args) => {
            const animation = activeScope.execute(() => animeAnimate(...args));

            return registerPlayback(animation);
        };

        const timeline: typeof animeCreateTimeline = (...args) =>
            registerPlayback(
                activeScope.execute(() => animeCreateTimeline(...args)),
            );

        const cleanup = setup({ root, animate, timeline });

        return () => {
            cleanup?.();
            animations.clear();
        };
    });

    return () => {
        observer?.disconnect();
        document.removeEventListener('visibilitychange', onVisibilityChange);
        scope.revert();
        animations.clear();
    };
}

/**
 * Defer decoration preparation until it is near the viewport. The loader is
 * told to render a static version when motion is reduced or observation is
 * unavailable, keeping content independent of animation support.
 */
export function observeLazyDecorations(
    root: MotionRoot,
    load: DecorationLoader,
    selector = '[data-motion-lazy]',
): () => void {
    if (typeof window === 'undefined') {
        return () => undefined;
    }

    const decorations = Array.from(root.querySelectorAll(selector));
    if (decorations.length === 0) {
        return () => undefined;
    }

    const motionPreference = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    );
    const loaderCleanups: Array<() => void> = [];
    const loadDecoration = (element: Element, mode: DecorationMode) => {
        const cleanup = load(element, mode);
        if (cleanup) {
            loaderCleanups.push(cleanup);
        }
    };
    const cleanupLoaders = () => {
        for (const cleanup of loaderCleanups.splice(0).reverse()) {
            cleanup();
        }
    };

    if (motionPreference.matches || !('IntersectionObserver' in window)) {
        decorations.forEach((element) => loadDecoration(element, 'static'));
        return cleanupLoaders;
    }

    const pending = new Set(decorations);
    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) {
                    continue;
                }

                observer.unobserve(entry.target);
                pending.delete(entry.target);
                loadDecoration(entry.target, 'motion');
            }
        },
        { rootMargin: '200px' },
    );

    const onMotionPreferenceChange = (event: MediaQueryListEvent) => {
        if (!event.matches) {
            return;
        }

        observer.disconnect();
        for (const element of pending) {
            loadDecoration(element, 'static');
        }
        pending.clear();
    };

    decorations.forEach((element) => observer.observe(element));
    motionPreference.addEventListener('change', onMotionPreferenceChange);

    return () => {
        observer.disconnect();
        motionPreference.removeEventListener(
            'change',
            onMotionPreferenceChange,
        );
        pending.clear();
        cleanupLoaders();
    };
}
