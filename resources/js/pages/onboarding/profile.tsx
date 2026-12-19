import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import StepSection from '@/components/onboarding/step-section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store } from '@/routes/onboarding/profile';

type AccountType =
    'solo' | 'company' | 'employee' | 'souvenir' | 'google_review';

type Defaults = {
    name: string | null;
    email: string | null;
    company_name: string | null;
    about: string | null;
    google_review_url: string | null;
    phone_country: string | null;
    phone_number: string | null;
    locale: string;
};

type Country = {
    iso: string;
    dial: string;
    label: string;
};

type Props = {
    accountType: AccountType;
    countries: Country[];
    defaults: Defaults;
};

const copy: Record<AccountType, { title: string; description: string }> = {
    solo: {
        title: 'Complete your profile',
        description:
            'This is the page people land on when they tap your card. You can refine it later.',
    },
    employee: {
        title: 'Complete your profile',
        description:
            'This is the page people land on when they tap your card. You can refine it later.',
    },
    company: {
        title: 'Set up your company profile',
        description:
            'Your company details appear on every card your team hands out.',
    },
    souvenir: {
        title: 'Name your memories album',
        description:
            'Tapping the card opens this album. Photos, videos and voice notes come next.',
    },
    google_review: {
        title: 'Point your card at Google',
        description:
            'Customers who tap this card go straight to your Google review page.',
    },
};

const textareaClasses =
    'flex w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm';

export default function ProfileSetup({
    accountType,
    countries,
    defaults,
}: Props) {
    const isCompany = accountType === 'company';
    const isSouvenir = accountType === 'souvenir';
    const isGoogleReview = accountType === 'google_review';

    return (
        <>
            <Head title={t('Set up your profile')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4">
                            <StepSection
                                title={
                                    isCompany
                                        ? t('Company information')
                                        : t('Personal information')
                                }
                            >
                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {isSouvenir
                                                ? t('Album title')
                                                : isGoogleReview
                                                  ? t('Card label')
                                                  : t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            autoFocus
                                            defaultValue={defaults.name ?? ''}
                                            placeholder={
                                                isSouvenir
                                                    ? t('Summer in Beirut')
                                                    : t('Your name')
                                            }
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('Email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            autoComplete="email"
                                            defaultValue={defaults.email ?? ''}
                                            placeholder="you@example.com"
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    {(isCompany || isGoogleReview) && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="company_name">
                                                {isGoogleReview
                                                    ? t('Business name')
                                                    : t('Company name')}
                                            </Label>
                                            <Input
                                                id="company_name"
                                                name="company_name"
                                                required
                                                defaultValue={
                                                    defaults.company_name ?? ''
                                                }
                                                placeholder="Tawasul Solutions"
                                            />
                                            <InputError
                                                message={errors.company_name}
                                            />
                                        </div>
                                    )}

                                    {isCompany && (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="industry">
                                                    {t('Industry')}
                                                </Label>
                                                <Input
                                                    id="industry"
                                                    name="industry"
                                                    placeholder={t(
                                                        'Hospitality',
                                                    )}
                                                />
                                                <InputError
                                                    message={errors.industry}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="website">
                                                    {t('Website')}
                                                </Label>
                                                <Input
                                                    id="website"
                                                    name="website"
                                                    type="url"
                                                    placeholder="https://example.com"
                                                />
                                                <InputError
                                                    message={errors.website}
                                                />
                                            </div>
                                        </>
                                    )}

                                    {isGoogleReview && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="google_review_url">
                                                {t('Google review link')}
                                            </Label>
                                            <Input
                                                id="google_review_url"
                                                name="google_review_url"
                                                type="url"
                                                required
                                                defaultValue={
                                                    defaults.google_review_url ??
                                                    ''
                                                }
                                                placeholder="https://g.page/r/.../review"
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                {t(
                                                    'Find this in your Google Business Profile under “Ask for reviews”.',
                                                )}
                                            </p>
                                            <InputError
                                                message={
                                                    errors.google_review_url
                                                }
                                            />
                                        </div>
                                    )}

                                    <div className="grid gap-2">
                                        <Label htmlFor="phone_number">
                                            {t('Phone number')}
                                        </Label>
                                        <div className="flex gap-2">
                                            <select
                                                name="phone_country"
                                                aria-label={t(
                                                    'Country dialling code',
                                                )}
                                                defaultValue={
                                                    defaults.phone_country ??
                                                    'AE'
                                                }
                                                className="h-9 w-28 shrink-0 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                {countries.map((country) => (
                                                    <option
                                                        key={country.iso}
                                                        value={country.iso}
                                                    >
                                                        {country.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <Input
                                                id="phone_number"
                                                name="phone_number"
                                                type="tel"
                                                defaultValue={
                                                    defaults.phone_number ?? ''
                                                }
                                                placeholder={t('Phone number')}
                                            />
                                        </div>
                                        <InputError
                                            message={
                                                errors.phone_number ??
                                                errors.phone_country
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="about">
                                            {isSouvenir
                                                ? t('Message')
                                                : t('Bio')}
                                        </Label>
                                        <textarea
                                            id="about"
                                            name="about"
                                            rows={4}
                                            defaultValue={defaults.about ?? ''}
                                            placeholder={
                                                isSouvenir
                                                    ? t(
                                                          'A few words to greet whoever taps this card',
                                                      )
                                                    : t(
                                                          'Tell us a bit about yourself',
                                                      )
                                            }
                                            className={textareaClasses}
                                        />
                                        <InputError message={errors.about} />
                                    </div>

                                    <fieldset className="grid gap-2">
                                        <legend className="mb-2 text-sm font-medium">
                                            {t('Profile language')}
                                        </legend>
                                        <div className="inline-flex w-fit rounded-lg border bg-muted/50 p-1">
                                            {[
                                                {
                                                    value: 'en',
                                                    label: 'English',
                                                },
                                                {
                                                    value: 'de',
                                                    label: 'Deutsch',
                                                },
                                                {
                                                    value: 'ar',
                                                    label: 'العربية',
                                                },
                                            ].map((option) => (
                                                <label
                                                    key={option.value}
                                                    lang={option.value}
                                                    className={cn(
                                                        'cursor-pointer rounded-md px-4 py-1.5 text-sm transition-colors',
                                                        'has-[:checked]:bg-background has-[:checked]:font-medium has-[:checked]:shadow-xs',
                                                        'has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40',
                                                    )}
                                                >
                                                    <input
                                                        type="radio"
                                                        name="locale"
                                                        value={option.value}
                                                        defaultChecked={
                                                            defaults.locale ===
                                                            option.value
                                                        }
                                                        className="sr-only"
                                                    />
                                                    {option.label}
                                                </label>
                                            ))}
                                        </div>
                                        <InputError message={errors.locale} />
                                    </fieldset>
                                </div>
                            </StepSection>
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                data-test="profile-continue"
                            >
                                {processing && <Spinner />}
                                {t('Continue')}
                            </Button>
                        </StepFooter>
                    </>
                )}
            </Form>
        </>
    );
}

// Worked out from the page's own props rather than set while drawing, which
// left this heading behind on the steps that follow.
ProfileSetup.layout = ({ accountType }: Props) => copy[accountType];
