import { Head } from '@inertiajs/react';
import { Mail, MessageSquare, Phone, Reply } from 'lucide-react';
import {
    EmptyState,
    PageHeader,
    PersonAvatar,
    StatusBadge,
} from '@/components/admin/admin-ui';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { index } from '@/routes/owner/inquiries';

type OwnerInquiry = {
    id: number;
    isUnread: boolean;
    name: string;
    email: string | null;
    phone: string | null;
    message: string;
    date: string | null;
};

export default function Inquiries({
    inquiries,
}: {
    inquiries: OwnerInquiry[];
}) {
    const unread = inquiries.filter((inquiry) => inquiry.isUnread).length;

    return (
        <>
            <Head title={t('Enquiries')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <PageHeader
                    icon={MessageSquare}
                    title={t('Enquiries')}
                    description={
                        unread > 0
                            ? t(
                                  ':unread new since you last looked · :total in total',
                                  { unread, total: inquiries.length },
                              )
                            : t('Messages visitors sent from your card.')
                    }
                />

                {inquiries.length === 0 ? (
                    <div className="rounded-2xl border bg-card shadow-xs">
                        <EmptyState
                            icon={MessageSquare}
                            title={t('No messages yet')}
                            description={t(
                                'When someone sends you a message from your card, it lands here.',
                            )}
                        />
                    </div>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {inquiries.map((inquiry) => (
                            <li
                                key={inquiry.id}
                                className={
                                    inquiry.isUnread
                                        ? 'rounded-2xl border border-strong bg-card p-5 shadow-sm'
                                        : 'rounded-2xl border bg-card p-5 shadow-xs'
                                }
                            >
                                <div className="flex items-start gap-3">
                                    <PersonAvatar name={inquiry.name} />
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="font-semibold">
                                                {inquiry.name}
                                            </h2>
                                            {inquiry.isUnread && (
                                                <StatusBadge tone="info">
                                                    {t('New')}
                                                </StatusBadge>
                                            )}
                                            <span className="ms-auto text-xs text-muted-foreground">
                                                {inquiry.date}
                                            </span>
                                        </div>
                                        <div className="mt-0.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                            {inquiry.email && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Mail className="size-3" />
                                                    {inquiry.email}
                                                </span>
                                            )}
                                            {inquiry.phone && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Phone className="size-3" />
                                                    {inquiry.phone}
                                                </span>
                                            )}
                                        </div>

                                        <p className="mt-3 text-sm leading-relaxed whitespace-pre-line">
                                            {inquiry.message}
                                        </p>

                                        <div className="mt-4 flex flex-wrap gap-2">
                                            {inquiry.email && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    asChild
                                                >
                                                    <a
                                                        href={`mailto:${inquiry.email}`}
                                                    >
                                                        <Reply className="size-4" />
                                                        {t('Reply by email')}
                                                    </a>
                                                </Button>
                                            )}
                                            {inquiry.phone && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={`tel:${inquiry.phone.replace(/\s+/g, '')}`}
                                                    >
                                                        <Phone className="size-4" />
                                                        {t('Call')}
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Inquiries.layout = {
    breadcrumbs: [{ title: 'Enquiries', href: index() }],
};
