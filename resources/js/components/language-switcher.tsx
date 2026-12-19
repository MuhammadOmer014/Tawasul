import { router, usePage } from '@inertiajs/react';
import { Check, Globe } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { update as updateLocale } from '@/routes/locale';

/**
 * Save a language choice. The page reloads in the new language once the
 * server answers (see app.tsx), so there is nothing to update here.
 *
 * Null goes back to the site default.
 */
export function chooseLocale(code: string | null): void {
    router.put(
        updateLocale().url,
        { locale: code },
        { preserveScroll: true, preserveState: false },
    );
}

/**
 * A small globe menu for choosing the language, for screens anyone can see:
 * sign in, the landing page, public cards. Signed-in people also have
 * Settings › Language.
 */
export function LanguageSwitcher({
    className,
    align = 'end',
    compact = false,
}: {
    className?: string;
    align?: 'start' | 'center' | 'end';
    /** On phones show the language code, or just the globe on the narrowest. */
    compact?: boolean;
}) {
    const { i18n } = usePage().props;

    if (i18n.available.length < 2) {
        return null;
    }

    const current = i18n.available.find((item) => item.code === i18n.locale);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className={cn(
                    'inline-flex h-8 items-center gap-1.5 rounded-full px-2.5 text-[13px] font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none',
                    className,
                )}
                aria-label={t('Language')}
            >
                <Globe className="size-4" />
                {compact && (
                    <span className="hidden uppercase min-[360px]:inline sm:hidden">
                        {i18n.locale}
                    </span>
                )}
                <span className={cn(compact && 'hidden sm:inline')}>
                    {current?.label ?? i18n.locale.toUpperCase()}
                </span>
            </DropdownMenuTrigger>
            <DropdownMenuContent align={align} className="min-w-40">
                {i18n.available.map((item) => (
                    <DropdownMenuItem
                        key={item.code}
                        lang={item.code}
                        onSelect={() => {
                            if (item.code !== i18n.locale) {
                                chooseLocale(item.code);
                            }
                        }}
                        className="justify-between"
                    >
                        {item.label}
                        {item.code === i18n.locale && (
                            <Check className="size-4" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * The full list as selectable cards, for the settings screens.
 */
export function LanguageOptions({
    value,
    onChange,
    options,
    name = 'locale',
}: {
    value: string | null;
    onChange: (code: string | null) => void;
    options: { code: string | null; label: string; hint?: string }[];
    name?: string;
}) {
    return (
        <div role="radiogroup" className="grid gap-2 sm:max-w-md">
            {options.map((option) => {
                const checked = option.code === value;

                return (
                    <label
                        key={option.code ?? 'default'}
                        className={cn(
                            'flex cursor-pointer items-center justify-between gap-3 rounded-xl border px-4 py-3 transition-colors',
                            'has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40',
                            checked
                                ? 'border-foreground bg-muted/60'
                                : 'hover:bg-muted/40',
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            className="sr-only"
                            checked={checked}
                            onChange={() => onChange(option.code)}
                        />
                        <span className="min-w-0">
                            <span
                                lang={option.code ?? undefined}
                                className="block text-sm font-medium"
                            >
                                {option.label}
                            </span>
                            {option.hint && (
                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                    {option.hint}
                                </span>
                            )}
                        </span>
                        <span
                            aria-hidden
                            className={cn(
                                'flex size-5 shrink-0 items-center justify-center rounded-full border',
                                checked &&
                                    'border-foreground bg-foreground text-background',
                            )}
                        >
                            {checked && <Check className="size-3" />}
                        </span>
                    </label>
                );
            })}
        </div>
    );
}
