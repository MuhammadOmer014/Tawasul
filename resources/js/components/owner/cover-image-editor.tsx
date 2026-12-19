import { Form } from '@inertiajs/react';
import { Crop, ImagePlus, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import ImageCropper from '@/components/onboarding/image-cropper';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { cover as updateCover } from '@/routes/owner/profiles';

export type CoverDesign = { key: string; background: string };

/** Width over height of the cover, as the editor shows and crops it. */
const COVER_ASPECT = 3;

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
 * The cover, with the same kind of choices as the profile picture: upload a
 * photo (and crop it to the cover's shape), pick a ready-made design, or
 * have no cover at all.
 */
export function CoverImageEditor({
    profileId,
    currentUrl,
    currentPreset,
    designs,
}: {
    profileId: number;
    currentUrl: string | null;
    currentPreset: string | null;
    designs: CoverDesign[];
}) {
    const inputRef = useRef<HTMLInputElement>(null);

    //  keep: the photo already saved; upload: a new file;
    //  preset: a ready-made design; none: no cover.
    const initialSource =
        currentUrl !== null
            ? 'keep'
            : currentPreset !== null
              ? 'preset'
              : 'none';

    const [source, setSource] = useState<'keep' | 'upload' | 'preset' | 'none'>(
        initialSource,
    );
    const [preset, setPreset] = useState(currentPreset);
    const [uploadUrl, setUploadUrl] = useState<string | null>(null);
    const [pending, setPending] = useState<{ file: File; url: string } | null>(
        null,
    );
    const [cropping, setCropping] = useState(false);
    // The photo as chosen, before any crop, so cropping again starts from
    // the whole picture rather than from the last crop.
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
            // Straight to the crop: a cover is rarely the right shape as is.
            setCropping(true);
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

    const chooseDesign = (key: string) => {
        setPreset(key);
        setSource('preset');
        setInputFile(inputRef.current, null);
        setPending(null);
    };

    const removeCover = () => {
        setSource('none');
        setInputFile(inputRef.current, null);
        setPending(null);
    };

    const design = designs.find((item) => item.key === preset);
    const photo =
        source === 'keep' ? currentUrl : source === 'upload' ? uploadUrl : null;

    const unchanged =
        source === initialSource &&
        (source !== 'preset' || preset === currentPreset);

    // The server only knows upload, preset and none; keeping what is there
    // needs no request at all, and Save is off in that case.
    const submitted = source === 'keep' ? 'none' : source;

    return (
        <Form
            {...updateCover.form(profileId)}
            options={{ preserveScroll: true }}
            onSuccess={() => setInputFile(inputRef.current, null)}
            disableWhileProcessing
            className="grid gap-6"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        ref={inputRef}
                        id={`cover-${profileId}`}
                        name="cover"
                        type="file"
                        accept="image/*"
                        onChange={(event) => {
                            pick(event.target.files?.[0] ?? null);
                        }}
                        className="sr-only"
                    />
                    <input type="hidden" name="source" value={submitted} />
                    <input
                        type="hidden"
                        name="cover_preset"
                        value={source === 'preset' ? (preset ?? '') : ''}
                    />

                    {/* What the cover will look like once saved. */}
                    <label
                        htmlFor={`cover-${profileId}`}
                        className="group relative block aspect-[3/1] w-full cursor-pointer overflow-hidden rounded-lg border bg-muted has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/40"
                        style={
                            source === 'preset' && design
                                ? { background: design.background }
                                : undefined
                        }
                    >
                        {photo && (
                            <img
                                src={photo}
                                alt=""
                                className="size-full object-cover"
                            />
                        )}
                        {source === 'none' && (
                            <span className="flex size-full flex-col items-center justify-center gap-1 text-sm text-muted-foreground">
                                <ImagePlus className="size-5" />
                                {t('No cover yet')}
                            </span>
                        )}
                        <span className="sr-only">
                            {t('Upload a cover photo')}
                        </span>
                    </label>

                    <div className="flex flex-wrap gap-2">
                        <label
                            htmlFor={`cover-${profileId}`}
                            className="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium shadow-xs transition-colors hover:bg-accent"
                        >
                            <ImagePlus className="size-4" />
                            {t('Upload photo')}
                        </label>
                        {photo !== null && source === 'keep' && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    // Re-crop the saved photo: fetch it back
                                    // as a file the cropper can work on.
                                    void fetch(photo)
                                        .then((response) => response.blob())
                                        .then((blob) =>
                                            pick(
                                                new File([blob], 'cover', {
                                                    type: blob.type,
                                                }),
                                            ),
                                        );
                                }}
                            >
                                <Crop className="size-4" />
                                {t('Crop image')}
                            </Button>
                        )}
                        {source === 'upload' && original && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => pick(original)}
                            >
                                <Crop className="size-4" />
                                {t('Crop image')}
                            </Button>
                        )}
                        {source !== 'none' && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={removeCover}
                                className="text-muted-foreground"
                            >
                                <Trash2 className="size-4" />
                                {t('Remove cover')}
                            </Button>
                        )}
                    </div>

                    <InputError message={errors.cover} />

                    {pending && cropping && (
                        <div className="rounded-xl border p-4">
                            <ImageCropper
                                src={pending.url}
                                aspect={COVER_ASPECT}
                                title={t('Edit cover image')}
                                onCancel={discardPending}
                                onSave={(blob) =>
                                    acceptPhoto(
                                        new File([blob], 'cover.jpg', {
                                            type: 'image/jpeg',
                                        }),
                                    )
                                }
                            />
                            <button
                                type="button"
                                onClick={() => acceptPhoto(pending.file)}
                                className="mt-2 text-xs text-muted-foreground underline-offset-4 hover:underline"
                            >
                                {t('Use the whole photo without cropping')}
                            </button>
                        </div>
                    )}

                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            {t('Choose a design')}
                        </legend>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {designs.map((item) => {
                                const isChosen =
                                    source === 'preset' && preset === item.key;

                                return (
                                    <button
                                        key={item.key}
                                        type="button"
                                        onClick={() => chooseDesign(item.key)}
                                        aria-label={t('Design :name', {
                                            name: item.key,
                                        })}
                                        aria-pressed={isChosen}
                                        style={{ background: item.background }}
                                        className={cn(
                                            'aspect-[3/1] w-full rounded-md border transition-transform hover:scale-[1.03]',
                                            isChosen &&
                                                'ring-2 ring-foreground ring-offset-2 ring-offset-card',
                                        )}
                                    />
                                );
                            })}
                        </div>
                        <InputError
                            message={errors.cover_preset}
                            className="mt-2"
                        />
                    </fieldset>

                    <div>
                        <Button
                            type="submit"
                            disabled={unchanged || pending !== null}
                        >
                            {processing && <Spinner className="size-4" />}
                            {t('Save cover')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
