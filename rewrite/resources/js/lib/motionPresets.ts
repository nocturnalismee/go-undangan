import { stagger } from 'animejs/utils';
import type { AnimationParams } from 'animejs';
import type { MotionContext } from './motion';

type MotionPreset = (context: MotionContext) => void;

const presets: Record<string, MotionPreset> = {
    'fade-rise': ({ root, animate }) => {
        const sections = Array.from(
            root.querySelectorAll<HTMLElement>(':scope > section'),
        );

        if (sections.length === 0) {
            return;
        }

        animate(sections, {
            opacity: [0, 1],
            translateY: [16, 0],
            duration: 600,
            delay: stagger(90),
            ease: 'out(3)',
        });
    },
    'purnama-cover': ({ root, timeline }) => {
        const cover = root.querySelector<HTMLElement>('.gu-invitation-cover');

        if (!cover) {
            return;
        }

        const motion = timeline();
        const moon = cover.querySelector<HTMLElement>('.gu-cover-ornament');

        if (moon) {
            motion.add(
                moon,
                {
                    opacity: [0, 1],
                    scale: [0.82, 1],
                    rotate: [-10, 0],
                    duration: 700,
                    ease: 'out(3)',
                },
                0,
            );
        }

        const steps: Array<{
            selector: string;
            offset: number;
            params: AnimationParams;
        }> = [
            {
                selector: '.gu-eyebrow',
                offset: 120,
                params: { translateY: [14, 0], duration: 420 },
            },
            {
                selector: '.gu-personal-greeting',
                offset: 220,
                params: { translateY: [16, 0], duration: 450 },
            },
            {
                selector: 'h1',
                offset: 320,
                params: { translateY: [20, 0], duration: 640 },
            },
            {
                selector: '.gu-invitation-intro',
                offset: 520,
                params: { translateY: [16, 0], duration: 480 },
            },
            {
                selector: '.gu-invitation-link',
                offset: 660,
                params: {
                    translateY: [12, 0],
                    scale: [0.96, 1],
                    duration: 380,
                },
            },
        ];

        for (const step of steps) {
            const element = cover.querySelector<HTMLElement>(step.selector);

            if (!element) {
                continue;
            }

            motion.add(
                element,
                { ...step.params, ease: 'out(3)' },
                step.offset,
            );
        }
    },
};

export function findMotionPreset(name: string): MotionPreset | undefined {
    return Object.prototype.hasOwnProperty.call(presets, name)
        ? presets[name]
        : undefined;
}
