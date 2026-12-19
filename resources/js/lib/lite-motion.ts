/**
 * True on phones and tablets. Safari on iPhone closes a page that uses too
 * much graphics memory, and animated blurs, masks and endless loops add up
 * quickly there, so decorative motion is kept to simple fades and slides.
 */
export const liteMotion =
    typeof window !== 'undefined' &&
    window.matchMedia('(hover: none) and (pointer: coarse)').matches;

/** A blur for an animation step, left out entirely on phones and tablets. */
export function softBlur(px: number): { filter?: string } {
    return liteMotion ? {} : { filter: `blur(${px}px)` };
}
