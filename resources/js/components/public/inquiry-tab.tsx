import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import CopyField from '@/components/public/copy-field';
import FollowMe from '@/components/public/follow-me';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { PublicProfile, PublicProfileLink } from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    links: PublicProfileLink[];
};

const fieldClasses =
    'w-full rounded-lg bg-muted/60 p-4 text-sm outline-none transition-shadow placeholder:text-muted-foreground focus-visible:ring-3 focus-visible:ring-ring/40';

export default function InquiryTab({ profile, links }: Props) {
    return (
        <div className="rounded-xl bg-card p-6 shadow-sm">
            <div className="mb-8 flex items-center justify-between gap-4">
                <span className="flex items-center gap-2 font-medium">
                    <span
                        aria-hidden
                        className="size-2 rounded-full bg-muted-foreground/40"
                    />
                    {t('Get in touch')}
                </span>

                {profile.isAvailable && (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-semibold tracking-wide text-emerald-700 uppercase dark:bg-emerald-950 dark:text-emerald-300">
                        <span className="size-1.5 rounded-full bg-emerald-500" />
                        {t('Available for work')}
                    </span>
                )}
            </div>

            <h1 className="mb-3 text-3xl font-bold tracking-tight">
                {t('Enquiry')}
            </h1>
            <p className="mb-6 text-muted-foreground">
                {t('Got a project in mind? Send :name a message.', {
                    name: profile.name.split(' ')[0],
                })}
            </p>

            {(profile.phone || profile.email) && (
                <div className="mb-6 space-y-2">
                    {profile.phone && <CopyField value={profile.phone} />}
                    {profile.email && <CopyField value={profile.email} />}
                </div>
            )}

            <Form
                {...profileRoutes(profile.key).inquiry()}
                resetOnSuccess
                disableWhileProcessing
                options={{ preserveScroll: true, preserveState: true }}
                className="space-y-4"
            >
                {({ processing, errors, recentlySuccessful }) => (
                    <>
                        <div>
                            <input
                                name="name"
                                required
                                autoComplete="name"
                                placeholder={t('Name')}
                                className={fieldClasses}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div>
                            <input
                                name="email"
                                type="email"
                                required
                                autoComplete="email"
                                placeholder={t('Email')}
                                className={fieldClasses}
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div>
                            <input
                                name="phone"
                                type="tel"
                                autoComplete="tel"
                                placeholder={t('Phone (optional)')}
                                className={fieldClasses}
                            />
                            <InputError message={errors.phone} />
                        </div>

                        <div>
                            <textarea
                                name="message"
                                required
                                rows={6}
                                placeholder={t('Message')}
                                className={fieldClasses}
                            />
                            <InputError message={errors.message} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full rounded-lg py-6 text-base"
                        >
                            {processing && <Spinner />}
                            {t('Submit enquiry')}
                        </Button>

                        {recentlySuccessful && (
                            <p
                                role="status"
                                className="text-center text-sm font-medium text-emerald-600 dark:text-emerald-400"
                            >
                                {t('Thanks — your message has been sent.')}
                            </p>
                        )}
                    </>
                )}
            </Form>

            {links.length > 0 && (
                <FollowMe links={links} className="mt-10 border-t pt-6" />
            )}
        </div>
    );
}
