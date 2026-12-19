import { ArrowLeft, FileText, ImageIcon, Video } from 'lucide-react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type MediaKind = 'image' | 'video' | 'file';

type Props = {
    active: MediaKind;
    onChange: (kind: MediaKind) => void;
    onBack: () => void;
};

const kinds = [
    { key: 'image', label: 'Images', icon: ImageIcon },
    { key: 'video', label: 'Videos', icon: Video },
    { key: 'file', label: 'Files', icon: FileText },
] as const;

/**
 * The media tab's own floating menu, which stands in for the main tab bar
 * while browsing media: a way back, then the three kinds.
 */
export default function MediaBottomNav({ active, onChange, onBack }: Props) {
    return (
        <nav
            aria-label={t('Media type')}
            className="fixed bottom-6 left-1/2 z-20 -translate-x-1/2"
        >
            <div className="no-scrollbar flex max-w-[95vw] items-center gap-1 overflow-x-auto rounded-full bg-card px-3 py-2.5 shadow-lg ring-1 ring-black/5 dark:ring-white/10">
                <button
                    type="button"
                    onClick={onBack}
                    aria-label={t('Back')}
                    className="shrink-0 rounded-full p-2 text-foreground transition-colors hover:text-muted-foreground"
                >
                    <ArrowLeft className="size-5" aria-hidden />
                </button>

                {kinds.map((kind) => {
                    const isActive = kind.key === active;

                    return (
                        <button
                            key={kind.key}
                            type="button"
                            onClick={() => onChange(kind.key)}
                            aria-current={isActive ? 'true' : undefined}
                            className={cn(
                                'flex shrink-0 items-center gap-2 rounded-full text-sm font-medium whitespace-nowrap transition-colors',
                                isActive
                                    ? 'bg-primary px-4 py-2 text-primary-foreground'
                                    : 'p-2 text-foreground hover:text-muted-foreground',
                            )}
                        >
                            <kind.icon className="size-5" aria-hidden />
                            {isActive ? (
                                t(kind.label)
                            ) : (
                                <span className="sr-only">{t(kind.label)}</span>
                            )}
                        </button>
                    );
                })}
            </div>
        </nav>
    );
}
