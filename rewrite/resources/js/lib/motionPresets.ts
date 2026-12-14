import { stagger } from 'animejs/utils';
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
};

export function findMotionPreset(name: string): MotionPreset | undefined {
    return Object.prototype.hasOwnProperty.call(presets, name)
        ? presets[name]
        : undefined;
}
