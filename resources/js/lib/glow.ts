import { MouseEvent } from 'react';

/**
 * Hover handlers that cast a soft theme-colored glow on a card — used across
 * the public site so every card shares the same interaction language.
 */
export function cardGlow(color: string) {
    return {
        onMouseEnter: (e: MouseEvent<HTMLElement>) => {
            e.currentTarget.style.boxShadow = `0 24px 70px -30px ${color}aa`;
        },
        onMouseLeave: (e: MouseEvent<HTMLElement>) => {
            e.currentTarget.style.boxShadow = '';
        },
    };
}
