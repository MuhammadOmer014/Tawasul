import type { ReactNode } from 'react';

type Props = {
    children: ReactNode;
};

/**
 * The frame every public page sits in.
 *
 * The body is a rounded sheet the width of the card itself, lifted off the
 * canvas by a band of padding, so the background hugs the profile rather than
 * stretching across the window. The sheet keeps the soft wash the white cards
 * need to sit raised on.
 */
export default function PublicShell({ children }: Props) {
    return (
        <div className="min-h-svh bg-canvas-accent p-3">
            <div className="relative mx-auto min-h-[calc(100svh-1.5rem)] w-full max-w-md rounded-2xl bg-canvas">
                {children}
            </div>
        </div>
    );
}
