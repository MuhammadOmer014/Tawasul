import { Form, Head } from '@inertiajs/react';
import { Camera, ImagePlus, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import ImageCropper from '@/components/onboarding/image-cropper';
import StepFooter from '@/components/onboarding/step-footer';
import StepSection from '@/components/onboarding/step-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store } from '@/routes/onboarding/profile-image';

type Avatar = { seed: string; url: string };

type Props = {
    preview: {
        name: string | null;
        username: string | null;
        uploadedUrl: string | null;
        style: string | null;
        seed: string | null;
        background: string | null;
    };
    gallery: { label: string; style: string; avatars: Avatar[] }[];
    backgrounds: string[];
};

/**
 * Put a file onto a file input so it submits with the surrounding form.
 */
function setInputFile(input: HTMLInputElement | null, file: File | null): void {
    if (input === null) {
        return;
    }

    if (file === null) {
        input.value = '';

        return;
    }

    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
}

export default function ProfileImage({ preview, gallery, backgrounds }: Props) {
    const inputRef = useRef<HTMLInputElement>(null);

    const [tab, setTab] = useState(
        gallery.find((group) => group.style === preview.style)?.style ??
            gallery[0]?.style,
    );
    const [chosen, setChosen] = useState<{
        style: string;
        seed: string;
    } | null>(
        preview.style && preview.seed
            ? { style: preview.style, seed: preview.seed }
            : null,
    );
    const [background, setBackground] = useState(preview.background ?? '');

    // The picture that will be submitted, once confirmed.
    const [committed, setCommitted] = useState<string | null>(
        preview.uploadedUrl,
    );
    // A freshly picked file, still being previewed or cropped.
    const [pending, setPending] = useState<{ file: File; url: string } | null>(
        null,
    );
    const [editing, setEditing] = useState(false);

    // Object URLs leak until revoked, so tie each one to the state it backs.
    useEffect(() => {
        return () => {
            if (pending) {
                URL.revokeObjectURL(pending.url);
            }
        };
    }, [pending]);

    const pick = (file: File | null) => {
        if (file === null) {
            return;
        }

        setPending({ file, url: URL.createObjectURL(file) });
        setEditing(false);
    };

    const discardPending = () => {
        setInputFile(inputRef.current, null);
        setPending(null);
        setEditing(false);
    };

    const commit = (file: File) => {
        setInputFile(inputRef.current, file);
        setCommitted((current) => {
            if (current && current !== preview.uploadedUrl) {
                URL.revokeObjectURL(current);
            }

            return URL.createObjectURL(file);
        });
        // An upload and a gallery avatar are alternatives, not a stack.
        setChosen(null);
        setPending(null);
        setEditing(false);
    };

    const removePhoto = () => {
        setInputFile(inputRef.current, null);
        setCommitted(null);
    };

    const chooseAvatar = (style: string, seed: string) => {
        setChosen({ style, seed });
        removePhoto();
        discardPending();
    };

    const shownAvatar =
        committed ??
        gallery
            .find((group) => group.style === chosen?.style)
            ?.avatars.find((avatar) => avatar.seed === chosen?.seed)?.url ??
        null;

    const initial = preview.name?.trim().charAt(0).toUpperCase() ?? 'T';
    const activeGroup = gallery.find((group) => group.style === tab);

    return (
        <>
            <Head title={t('Choose your profile image')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <input
                            ref={inputRef}
                            id="avatar"
                            name="avatar"
                            type="file"
                            accept="image/*"
                            onChange={(event) =>
                                pick(event.target.files?.[0] ?? null)
                            }
                            className="sr-only"
                        />
                        <input
                            type="hidden"
                            name="avatar_style"
                            value={chosen?.style ?? ''}
                        />
                        <input
                            type="hidden"
                            name="avatar_seed"
                            value={chosen?.seed ?? ''}
                        />
                        <input
                            type="hidden"
                            name="avatar_background"
                            value={background}
                        />

                        <div className="grid gap-4">
                            <StepSection title="Profile preview">
                                <div className="flex flex-col items-center py-4">
                                    {/* Not clipped itself, so the camera badge
                                        can sit on the circle's edge. */}
                                    <label
                                        htmlFor="avatar"
                                        className="relative block size-28 cursor-pointer has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40"
                                    >
                                        <span
                                            className={cn(
                                                'block size-full overflow-hidden rounded-full shadow-lg transition-opacity hover:opacity-90',
                                                background === '' && 'bg-muted',
                                            )}
                                            style={{
                                                backgroundColor:
                                                    background || undefined,
                                            }}
                                        >
                                            {shownAvatar ? (
                                                <img
                                                    src={shownAvatar}
                                                    alt=""
                                                    className="size-full object-cover"
                                                />
                                            ) : (
                                                <span className="flex size-full items-center justify-center text-3xl font-semibold text-foreground/70">
                                                    {initial}
                                                </span>
                                            )}
                                        </span>

                                        <span
                                            aria-hidden
                                            className="absolute end-0 bottom-1 flex size-9 items-center justify-center rounded-full bg-primary text-primary-foreground ring-4 ring-card"
                                        >
                                            <Camera className="size-4" />
                                        </span>
                                        <span className="sr-only">
                                            {t('Upload a profile photo')}
                                        </span>
                                    </label>

                                    <p className="mt-4 font-semibold">
                                        {preview.name ?? t('Your name')}
                                    </p>
                                    {preview.username && (
                                        <p className="text-sm text-muted-foreground">
                                            @{preview.username}
                                        </p>
                                    )}
                                </div>
                            </StepSection>

                            <StepSection title="Customise your profile">
                                <div className="flex flex-col items-center gap-2">
                                    <label
                                        htmlFor="avatar"
                                        className="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                                    >
                                        <ImagePlus className="size-4" />
                                        {t('Upload photo')}
                                    </label>

                                    {committed && (
                                        <button
                                            type="button"
                                            onClick={removePhoto}
                                            className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                        >
                                            <X className="size-3" aria-hidden />
                                            {t('Remove photo')}
                                        </button>
                                    )}

                                    <InputError message={errors.avatar} />
                                </div>

                                <fieldset className="mt-6">
                                    <legend className="mb-2 text-xs text-muted-foreground">
                                        {t('Background colour')}
                                    </legend>
                                    <div className="grid max-h-32 grid-cols-8 gap-2 overflow-y-auto rounded-md border p-3 sm:grid-cols-12">
                                        {backgrounds.map((colour) => (
                                            <button
                                                key={colour}
                                                type="button"
                                                onClick={() =>
                                                    setBackground(
                                                        background === colour
                                                            ? ''
                                                            : colour,
                                                    )
                                                }
                                                aria-label={t(
                                                    'Background :colour',
                                                    {
                                                        colour,
                                                    },
                                                )}
                                                aria-pressed={
                                                    background === colour
                                                }
                                                style={{
                                                    backgroundColor: colour,
                                                }}
                                                className={cn(
                                                    'size-6 rounded-full border border-border transition-transform hover:scale-110',
                                                    background === colour &&
                                                        'ring-2 ring-select ring-offset-2 ring-offset-card',
                                                )}
                                            />
                                        ))}
                                    </div>
                                </fieldset>
                            </StepSection>

                            <StepSection title="Choose an avatar">
                                <div
                                    role="tablist"
                                    aria-label={t('Avatar styles')}
                                    className="mb-4 flex gap-1 overflow-x-auto rounded-lg bg-muted/60 p-1"
                                >
                                    {gallery.map((group) => (
                                        <button
                                            key={group.style}
                                            type="button"
                                            role="tab"
                                            aria-selected={tab === group.style}
                                            onClick={() => setTab(group.style)}
                                            className={cn(
                                                'shrink-0 rounded-md px-3 py-1.5 text-xs font-medium transition-colors',
                                                tab === group.style
                                                    ? 'bg-background shadow-xs'
                                                    : 'text-muted-foreground hover:text-foreground',
                                            )}
                                        >
                                            {group.label}
                                        </button>
                                    ))}
                                </div>

                                <div className="grid max-h-64 grid-cols-4 gap-3 overflow-y-auto rounded-md border p-3 sm:grid-cols-5">
                                    {activeGroup?.avatars.map((avatar) => {
                                        const isChosen =
                                            chosen?.style ===
                                                activeGroup.style &&
                                            chosen.seed === avatar.seed;

                                        return (
                                            <button
                                                key={avatar.seed}
                                                type="button"
                                                onClick={() =>
                                                    chooseAvatar(
                                                        activeGroup.style,
                                                        avatar.seed,
                                                    )
                                                }
                                                aria-label={t('Avatar :seed', {
                                                    seed: avatar.seed,
                                                })}
                                                aria-pressed={isChosen}
                                                className={cn(
                                                    'mx-auto size-14 overflow-hidden rounded-full border-2 transition-colors',
                                                    isChosen
                                                        ? 'border-foreground'
                                                        : 'border-border hover:border-foreground/40',
                                                )}
                                                style={{
                                                    backgroundColor:
                                                        background || undefined,
                                                }}
                                            >
                                                <img
                                                    src={avatar.url}
                                                    alt=""
                                                    loading="lazy"
                                                    className="size-full object-cover"
                                                />
                                            </button>
                                        );
                                    })}
                                </div>

                                <InputError
                                    message={
                                        errors.avatar_style ??
                                        errors.avatar_seed ??
                                        errors.avatar_background
                                    }
                                    className="mt-2"
                                />
                            </StepSection>

                            {pending && !editing && (
                                <StepSection title="Image preview">
                                    <img
                                        src={pending.url}
                                        alt=""
                                        className="max-h-96 w-full rounded-xl bg-muted object-contain"
                                    />

                                    <div className="mt-4 flex flex-wrap justify-between gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="rounded-lg"
                                            onClick={discardPending}
                                        >
                                            {t('Cancel')}
                                        </Button>

                                        <div className="flex gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                className="rounded-lg"
                                                onClick={() => setEditing(true)}
                                            >
                                                {t('Crop image')}
                                            </Button>
                                            <Button
                                                type="button"
                                                className="rounded-lg"
                                                onClick={() =>
                                                    commit(pending.file)
                                                }
                                            >
                                                {t('Use as is')}
                                            </Button>
                                        </div>
                                    </div>
                                </StepSection>
                            )}

                            {pending && editing && (
                                <StepSection>
                                    <ImageCropper
                                        src={pending.url}
                                        onCancel={() => setEditing(false)}
                                        onSave={(blob) =>
                                            commit(
                                                new File([blob], 'avatar.png', {
                                                    type: 'image/png',
                                                }),
                                            )
                                        }
                                    />
                                </StepSection>
                            )}
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                disabled={pending !== null}
                                data-test="profile-image-continue"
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

ProfileImage.layout = {
    title: 'Choose your profile image',
    description:
        'Select an avatar or upload your own photo to personalise your profile.',
};
