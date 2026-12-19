/**
 * The muted line a section shows in place of content it has none of.
 *
 * Sections stay on the page whether or not they have been filled in, so the
 * profile always reads as a complete shape.
 */
export default function EmptyNote({ children }: { children: string }) {
    return <p className="py-2 text-sm text-muted-foreground/70">{children}</p>;
}
