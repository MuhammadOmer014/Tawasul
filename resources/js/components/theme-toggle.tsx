import type { LucideIcon } from 'lucide-react';
import { Check, Monitor, Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';

const modes: { value: Appearance; label: string; icon: LucideIcon }[] = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];

/**
 * Light, Dark or System, from the top bar. The choice is kept in local
 * storage and a cookie (so the server paints the right theme first), and
 * System follows the OS as it changes. See use-appearance.
 */
export function ThemeToggle() {
    const { appearance, resolvedAppearance, updateAppearance } =
        useAppearance();
    const Current = resolvedAppearance === 'dark' ? Moon : Sun;
    const currentLabel =
        modes.find((mode) => mode.value === appearance)?.label ?? appearance;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('Theme: :theme. Change theme', {
                        theme: t(currentLabel),
                    })}
                >
                    <Current className="size-[18px]" strokeWidth={1.75} />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-40">
                <DropdownMenuLabel className="text-xs font-medium text-muted-foreground">
                    {t('Theme')}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {modes.map(({ value, label, icon: Icon }) => (
                    <DropdownMenuItem
                        key={value}
                        onSelect={() => updateAppearance(value)}
                        aria-checked={appearance === value}
                        role="menuitemradio"
                    >
                        <Icon className="size-4" />
                        <span className="flex-1">{t(label)}</span>
                        {appearance === value && (
                            <Check className="size-4" aria-hidden />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
