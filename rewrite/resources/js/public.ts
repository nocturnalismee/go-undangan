import { createMotionScope } from './lib/motion';
import { findMotionPreset } from './lib/motionPresets';

const roots = document.querySelectorAll<HTMLElement>('[data-motion-preset]');

for (const root of roots) {
    const preset = findMotionPreset(root.dataset.motionPreset ?? '');

    if (!preset) {
        continue;
    }

    createMotionScope(root, (context) => preset(context), {
        rootMargin: '0px 0px -10% 0px',
    });
}
