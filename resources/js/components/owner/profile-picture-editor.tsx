import { Form } from '@inertiajs/react';
import { Camera, Crop, ImagePlus, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import ImageCropper from '@/components/onboarding/image-cropper';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { avatar as updateAvatar } from '@/routes/owner/profiles';

export type AvatarGallery = {
    label: string;
    style: string;
    avatars: { seed: string; url: string }[];
}[];

export type CurrentAvatar = {
    uploadedUrl: string | null;
    style: string | null;
    seed: string | null;
    background: string | null;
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

/**
 * The profile picture, with the same choices as onboarding: upload a photo
 * (and crop it), pick a drawn avatar, or have neither and show the initial,
 * on a background colour of your choice.
 */
export function ProfilePictureEditor({
    profileId,
    name,
    current,
    gallery,
    backgrounds,
}: {
    profileId: number;
    name: string;
    current: CurrentAvatar;
    gallery: AvatarGallery;
    backgrounds: string[];
}) {
    const inputRef = useRef<HTMLInputElement>(null);

    // What the picture will be once saved.
    //  keep: the photo already on the profile; upload: a new file;
    //  gallery: a drawn avatar; none: just the initial.
    const initialSource =
        current.uploadedUrl !== null
            ? 'keep'
            : current.style && current.seed
              ? 'gallery'
              : 'none';

    const [source, setSource] = useState<
        'keep' | 'upload' | 'gallery' | 'none'
    >(initialSource);
    const [chosen, setChosen] = useState(
        current.style && current.seed
            ? { style: current.style, seed: current.seed }
            : null,
    );
    const [background, setBackground] = useState(current.background ?? '');
    const [tab, setTab] = useState(
        gallery.find((group) => group.style === current.style)?.style ??
            gallery[0]?.style,
    );

    const [uploadUrl, setUploadUrl] = useState<string | null>(null);
    const [pending, setPending] = useState<{ file: File; url: string } | null>(
        null,
    );
    const [cropping, setCropping] = useState(false);
    // The photo as chosen, before any crop, so cropping again starts from
    // the whole picture; and the one accepted, which is what gets saved.
    const [original, setOriginal] = useState<File | null>(null);
    const [accepted, setAccepted] = useState<File | null>(null);

    // Object URLs leak until revoked, so tie each one to the state it backs.
    useEffect(
        () => () => {
            if (pending) {
                URL.revokeObjectURL(pending.url);
            }
        },
        [pending],
    );
    useEffect(
        () => () => {
            if (uploadUrl) {
                URL.revokeObjectURL(uploadUrl);
            }
        },
        [uploadUrl],
    );

    const pick = (file: File | null) => {
        if (file !== null) {
            setOriginal(file);
            setPending({ file, url: URL.createObjectURL(file) });
            setCropping(false);
        }
    };

    const discardPending = () => {
        // Choosing a file put it on the input; put back the photo actually
        // accepted, if any.
        setInputFile(inputRef.current, source === 'upload' ? accepted : null);

        setPending(null);
        setCropping(false);
    };

    const acceptPhoto = (file: File) => {
        setInputFile(inputRef.current, file);
        setAccepted(file);
        setUploadUrl(URL.createObjectURL(file));
        setSource('upload');
        setPending(null);
        setCropping(false);
    };

    const chooseAvatar = (style: string, seed: string) => {
        setChosen({ style, seed });
        setSource('gallery');
        setInputFile(inputRef.current, null);
        setPending(null);
    };

    const removePicture = () => {
        setSource('none');
        setInputFile(inputRef.current, null);
        setPending(null);
    };

    const galleryUrl =
        gallery
            .find((group) => group.style === chosen?.style)
            ?.avatars.find((item) => item.seed === chosen?.seed)?.url ?? null;

    const shown =
        source === 'keep'
            ? current.uploadedUrl
            : source === 'upload'
              ? uploadUrl
              : source === 'gallery'
                ? galleryUrl
                : null;

    const unchanged =
        source === initialSource &&
        (source !== 'gallery' ||
            (chosen?.style === current.style &&
                chosen?.seed === current.seed)) &&
        background === (current.background ?? '');

    const initial = name.trim().charAt(0).toUpperCase() || 'T';
    const activeGroup = gallery.find((group) => group.style === tab);

    return (
        <Form
            {...updateAvatar.form(profileId)}
            options={{ preserveScroll: true }}
            onSuccess={() => {
                // A saved upload is now the profile's own photo.
                setInputFile(inputRef.current, null);
            }}
            disableWhileProcessing
            className="grid gap-6"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        ref={inputRef}
                        id={`avatar-${profileId}`}
                        name="avatar"
                        type="file"
                        accept="image/*"
                        onChange={(event) =>
                            pick(event.target.files?.[0] ?? null)
                        }
                        className="sr-only"
                    />
                    <input type="hidden" name="source" value={source} />
                    <input
                        type="hidden"
                        name="avatar_style"
                        value={
                            source === 'gallery' ? (chosen?.style ?? '') : ''
                        }
                    />
                    <input
                        type="hidden"
                        name="avatar_seed"
                        value={source === 'gallery' ? (chosen?.seed ?? '') : ''}
                    />
                    <input
                        type="hidden"
                        name="avatar_background"
                        value={background}
                    />

                    <div className="flex flex-wrap items-center gap-5">
                        {/* Not clipped itself, so the camera badge can sit
                            on the circle's edge. */}
                        <label
                            htmlFor={`avatar-${profileId}`}
                            className="relative block size-24 shrink-0 cursor-pointer rounded-full has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40"
                        >
                            <span
                                className={cn(
                                    'block size-full overflow-hidden rounded-full shadow-md transition-opacity hover:opacity-90',
                                    background === '' && 'bg-muted',
                                )}
                                style={{
                                    backgroundColor: background || undefined,
                                }}
                            >
                                {shown ? (
                                    <img
                                        src={shown}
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
                                className="absolute end-0 bottom-0 flex size-8 items-center justify-center rounded-full bg-primary text-primary-foreground ring-4 ring-card"
                            >
                                <Camera className="size-3.5" />
                            </span>
                            <span className="sr-only">
                                {t('Upload a profile photo')}
                            </span>
                        </label>

                        <div className="flex flex-wrap gap-2">
                            <label
                                htmlFor={`avatar-${profileId}`}
                                className="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium shadow-xs transition-colors hover:bg-accent"
                            >
                                <ImagePlus className="size-4" />
                                {t('Upload photo')}
                            </label>
                            {((source === 'upload' && original) ||
                                (source === 'keep' && current.uploadedUrl)) && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        if (source === 'upload') {
                                            pick(original);
                                            setCropping(true);

                                            return;
                                        }

                                        // The saved photo, fetched back as a
                                        // file the cropper can work on.
                                        void fetch(current.uploadedUrl ?? '')
                                            .then((response) => response.blob())
                                            .then((blob) => {
                                                pick(
                                                    new File([blob], 'avatar', {
                                                        type: blob.type,
                                                    }),
                                                );
                                                setCropping(true);
                                            });
                                    }}
                                >
                                    <Crop className="size-4" />
                                    {t('Crop image')}
                                </Button>
                            )}
                            {source !== 'none' && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={removePicture}
                                    className="text-muted-foreground"
                                >
                                    <Trash2 className="size-4" />
                                    {t('Remove picture')}
                                </Button>
                            )}
                        </div>
                    </div>

                    <InputError message={errors.avatar} />

                    {pending && !cropping && (
                        <div className="grid gap-3 rounded-xl border p-4">
                            <p className="text-sm font-medium">
                                {t('Image preview')}
                            </p>
                            <img
                                src={pending.url}
                                alt=""
                                className="max-h-80 w-full rounded-lg bg-muted object-contain"
                            />
                            <div className="flex flex-wrap justify-between gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={discardPending}
                                >
                                    {t('Cancel')}
                                </Button>
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setCropping(true)}
                                    >
                                        {t('Crop image')}
                                    </Button>
                                    <Button
                                        type="button"
                                        onClick={() =>
                                            acceptPhoto(pending.file)
                                        }
                                    >
                                        {t('Use as is')}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    )}

                    {pending && cropping && (
                        <div className="rounded-xl border p-4">
                            <ImageCropper
                                src={pending.url}
                                onCancel={() => setCropping(false)}
                                onSave={(blob) =>
                                    acceptPhoto(
                                        new File([blob], 'avatar.png', {
                                            type: 'image/png',
                                        }),
                                    )
                                }
                            />
                        </div>
                    )}

                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            {t('Background colour')}
                        </legend>
                        <div className="flex flex-wrap gap-2">
                            {backgrounds.map((colour) => (
                                <button
                                    key={colour}
                                    type="button"
                                    onClick={() =>
                                        setBackground(
                                            background === colour ? '' : colour,
                                        )
                                    }
                                    aria-label={t('Background :colour', {
                                        colour,
                                    })}
                                    aria-pressed={background === colour}
                                    style={{ backgroundColor: colour }}
                                    className={cn(
                                        'size-7 rounded-full border border-border transition-transform hover:scale-110',
                                        background === colour &&
                                            'ring-2 ring-foreground ring-offset-2 ring-offset-card',
                                    )}
                                />
                            ))}
                        </div>
                        <InputError
                            message={errors.avatar_background}
                            className="mt-2"
                        />
                    </fieldset>

                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            {t('Choose an avatar')}
                        </legend>
                        <div
                            role="tablist"
                            aria-label={t('Avatar styles')}
                            className="mb-3 flex gap-1 overflow-x-auto rounded-lg bg-muted/60 p-1"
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

                        <div className="grid max-h-72 grid-cols-4 gap-3 overflow-y-auto rounded-lg border p-3 sm:grid-cols-6 lg:grid-cols-8">
                            {activeGroup?.avatars.map((item) => {
                                const isChosen =
                                    source === 'gallery' &&
                                    chosen?.style === activeGroup.style &&
                                    chosen.seed === item.seed;

                                return (
                                    <button
                                        key={item.seed}
                                        type="button"
                                        onClick={() =>
                                            chooseAvatar(
                                                activeGroup.style,
                                                item.seed,
                                            )
                                        }
                                        aria-label={t('Avatar :seed', {
                                            seed: item.seed,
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
                                            src={item.url}
                                            alt=""
                                            loading="lazy"
                                            className="size-full object-cover"
                                        />
                                    </button>
                                );
                            })}
                        </div>
                        <InputError
                            message={errors.avatar_style ?? errors.avatar_seed}
                            className="mt-2"
                        />
                    </fieldset>

                    <div>
                        <Button
                            type="submit"
                            disabled={unchanged || pending !== null}
                        >
                            {processing && <Spinner className="size-4" />}
                            {t('Save picture')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
