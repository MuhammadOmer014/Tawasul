import { Check, Copy } from 'lucide-react';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';

type Props = {
    label?: string;
    value: string;
};

/**
 * A read-only detail with a copy button, as used in the contact blocks.
 */
export default function CopyField({ label, value }: Props) {
    const [copiedText, copy] = useClipboard();
    const copied = copiedText === value;

    return (
        <div className="rounded-lg bg-muted/60 p-3">
            {label && (
                <p className="mb-1 text-xs text-muted-foreground">{label}</p>
            )}

            <div className="flex items-center justify-between gap-3">
                <span className="min-w-0 truncate text-sm">{value}</span>

                <button
                    type="button"
                    onClick={() => copy(value)}
                    aria-label={
                        copied
                            ? t('Copied')
                            : t('Copy :item', { item: label ?? value })
                    }
                    className="shrink-0 rounded-full p-2 transition-colors hover:bg-background"
                >
                    {copied ? (
                        <Check className="size-4 text-emerald-500" />
                    ) : (
                        <Copy className="size-4 text-muted-foreground" />
                    )}
                </button>
            </div>
        </div>
    );
}
