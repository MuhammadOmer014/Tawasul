import type { LucideIcon } from 'lucide-react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    icon: LucideIcon;
    title: string;
    description: string;
} & (
    | {
          /** Submits with the form under this name. */
          name: string;
          defaultChecked: boolean;
          checked?: never;
          onCheckedChange?: never;
      }
    | {
          /** Controlled and client-only; nothing is submitted. */
          name?: never;
          defaultChecked?: never;
          checked: boolean;
          onCheckedChange: (checked: boolean) => void;
      }
);

/**
 * A labelled row with a switch on the right.
 *
 * The switch is a real checkbox styled with peer utilities rather than a
 * scripted control, so form-backed rows serialise without any extra wiring and
 * keyboard behaviour comes for free.
 */
export default function PreferenceSwitch({
    icon: Icon,
    title,
    description,
    name,
    defaultChecked,
    checked,
    onCheckedChange,
}: Props) {
    return (
        <label className="flex cursor-pointer items-center gap-4 rounded-xl border p-5 shadow-sm transition-all duration-200 hover:shadow-md has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40">
            <input
                type="checkbox"
                role="switch"
                name={name}
                value={name ? '1' : undefined}
                defaultChecked={defaultChecked}
                checked={checked}
                onChange={
                    onCheckedChange
                        ? (event) => onCheckedChange(event.target.checked)
                        : undefined
                }
                className="peer sr-only"
            />

            <span
                aria-hidden
                className={cn(
                    'relative h-6 w-11 shrink-0 rounded-full bg-input transition-colors',
                    'peer-checked:bg-primary',
                    'after:absolute after:start-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-background after:shadow-sm after:transition-transform',
                    'peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5',
                )}
            />

            <span className="min-w-0 flex-1">
                <span className="block text-sm font-semibold">{t(title)}</span>
                <span className="mt-0.5 block text-xs text-muted-foreground">
                    {t(description)}
                </span>
            </span>

            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-foreground">
                <Icon className="size-5" aria-hidden />
            </span>
        </label>
    );
}
