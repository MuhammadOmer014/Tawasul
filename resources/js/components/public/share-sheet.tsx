import { Check, Copy, X } from 'lucide-react';
import {
    FacebookMark,
    InstagramMark,
    WhatsAppMark,
    XMark,
} from '@/components/public/brand-icons';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';

type Props = {
    url: string;
    text: string;
    onClose: () => void;
};

/**
 * The sheet that slides up from a post's share button.
 *
 * Facebook, X and WhatsApp take real share intents. Instagram has no share
 * URL, so its tile copies the link for pasting instead.
 */
export default function ShareSheet({ url, text, onClose }: Props) {
    const [copiedText, copy] = useClipboard();
    const copied = copiedText === url;

    const encodedUrl = encodeURIComponent(url);
    const encodedText = encodeURIComponent(text);

    const targets = [
        {
            key: 'facebook',
            label: 'Facebook',
            icon: FacebookMark,
            tint: 'bg-[#1877F2]',
            href: `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`,
        },
        {
            key: 'x',
            label: 'X',
            icon: XMark,
            tint: 'bg-black',
            href: `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedText}`,
        },
        {
            key: 'whatsapp',
            label: 'WhatsApp',
            icon: WhatsAppMark,
            tint: 'bg-[#25D366]',
            href: `https://wa.me/?text=${encodedText}%20${encodedUrl}`,
        },
    ];

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Share post')}
            className="fixed inset-0 z-50 flex items-end justify-center bg-black/50"
            onClick={onClose}
        >
            <div
                className="w-full max-w-md rounded-t-2xl bg-card pb-[env(safe-area-inset-bottom)]"
                onClick={(event) => event.stopPropagation()}
            >
                <div className="relative border-b p-4 text-center">
                    <h2 className="font-semibold">{t('Share post')}</h2>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label={t('Close')}
                        className="absolute end-4 top-4 text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <div className="p-4">
                    <div className="grid grid-cols-4 gap-3">
                        {targets.map((target) => (
                            <a
                                key={target.key}
                                href={target.href}
                                target="_blank"
                                rel="noreferrer"
                                className="flex flex-col items-center gap-1.5"
                            >
                                <span
                                    className={`flex size-12 items-center justify-center rounded-full text-white ${target.tint}`}
                                >
                                    <target.icon className="size-6" />
                                </span>
                                <span className="text-xs">{target.label}</span>
                            </a>
                        ))}

                        <button
                            type="button"
                            onClick={() => copy(url)}
                            title={t(
                                'Instagram has no share link, so this copies the URL',
                            )}
                            className="flex flex-col items-center gap-1.5"
                        >
                            <span className="flex size-12 items-center justify-center rounded-full bg-linear-to-tr from-amber-400 via-rose-500 to-fuchsia-600 text-white">
                                <InstagramMark className="size-6" />
                            </span>
                            <span className="text-xs">Instagram</span>
                        </button>
                    </div>

                    <div className="mt-5 flex items-center gap-2 rounded-lg bg-muted p-2 ps-3">
                        <span className="min-w-0 flex-1 truncate text-sm">
                            {url}
                        </span>
                        <button
                            type="button"
                            onClick={() => copy(url)}
                            className="flex shrink-0 items-center gap-1.5 rounded-full bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground"
                        >
                            {copied ? (
                                <Check className="size-3.5" />
                            ) : (
                                <Copy className="size-3.5" />
                            )}
                            {copied ? t('Copied') : t('Copy')}
                        </button>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        className="mt-3 w-full rounded-lg bg-muted py-3 font-medium transition-colors hover:bg-accent"
                    >
                        {t('Cancel')}
                    </button>
                </div>
            </div>
        </div>
    );
}
