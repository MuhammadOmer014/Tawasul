import { Crosshair, MapPin, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

type Pin = { lat: number; lng: number };

type Props = {
    latitude: number | null;
    longitude: number | null;
    errors?: { latitude?: string; longitude?: string };
};

const round = (value: number) => Math.round(value * 1e7) / 1e7;

/**
 * Coordinates from what an owner is likely to paste: "25.2048, 55.2708",
 * or a full Google Maps link (…/@25.2,55.3,15z, ?q=25.2,55.3, !3d25.2!4d55.3).
 * Short maps.app.goo.gl links hide the place and cannot be read here.
 */
export function parsePin(text: string): Pin | null {
    const value = decodeURIComponent(text.trim());
    const patterns = [
        /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/,
        /@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/,
        /[?&](?:q|query|ll|destination|daddr|center)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/,
        /^(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)$/,
    ];

    for (const pattern of patterns) {
        const match = value.match(pattern);

        if (match) {
            const lat = Number(match[1]);
            const lng = Number(match[2]);

            if (Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
                return { lat: round(lat), lng: round(lng) };
            }
        }
    }

    return null;
}

/**
 * The exact spot people are sent to by "Get directions": from this device's
 * location, or from a pasted Google Maps link or coordinates. Saved with the
 * rest of the details form through the two hidden fields.
 */
export default function LocationPinField({
    latitude,
    longitude,
    errors = {},
}: Props) {
    const [pin, setPin] = useState<Pin | null>(
        latitude !== null && longitude !== null
            ? { lat: latitude, lng: longitude }
            : null,
    );
    const [pasted, setPasted] = useState('');
    const [locating, setLocating] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);

    const locate = () => {
        if (!('geolocation' in navigator) || !window.isSecureContext) {
            setProblem(
                t(
                    'This browser cannot share your location here. Paste a Google Maps link instead.',
                ),
            );

            return;
        }

        setLocating(true);
        setProblem(null);
        navigator.geolocation.getCurrentPosition(
            (position) => {
                setPin({
                    lat: round(position.coords.latitude),
                    lng: round(position.coords.longitude),
                });
                setLocating(false);
            },
            () => {
                setProblem(
                    t(
                        'Your location could not be read. Allow location access, or paste a Google Maps link.',
                    ),
                );
                setLocating(false);
            },
            { enableHighAccuracy: true, timeout: 15000 },
        );
    };

    const applyPasted = () => {
        const found = parsePin(pasted);

        if (found === null) {
            setProblem(
                t(
                    'No coordinates found. Open the place in Google Maps on a computer and copy the full link from the address bar, or paste coordinates like 25.2048, 55.2708.',
                ),
            );

            return;
        }

        setPin(found);
        setPasted('');
        setProblem(null);
    };

    return (
        <div className="grid gap-3 rounded-lg border p-4">
            <input type="hidden" name="latitude" value={pin?.lat ?? ''} />
            <input type="hidden" name="longitude" value={pin?.lng ?? ''} />

            <div>
                <p className="text-sm font-medium">{t('Map pin')}</p>
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Pin your exact spot so “Get directions” leads people to your door, starting from wherever they are.',
                    )}
                </p>
            </div>

            {pin && (
                <div className="overflow-hidden rounded-lg border">
                    <iframe
                        src={`https://maps.google.com/maps?q=${pin.lat},${pin.lng}&z=16&output=embed`}
                        title={t('Map pin')}
                        loading="lazy"
                        className="h-48 w-full border-0"
                    />
                    <div className="flex items-center justify-between gap-2 bg-muted/50 px-3 py-2 text-xs">
                        <span className="inline-flex items-center gap-1.5 font-mono">
                            <MapPin className="size-3.5" aria-hidden />
                            {pin.lat}, {pin.lng}
                        </span>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            className="h-7 px-2 text-xs"
                            onClick={() => setPin(null)}
                        >
                            <X className="size-3.5" />
                            {t('Remove pin')}
                        </Button>
                    </div>
                </div>
            )}

            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={locate}
                    disabled={locating}
                >
                    {locating ? (
                        <Spinner className="size-4" />
                    ) : (
                        <Crosshair className="size-4" />
                    )}
                    {t('Use my current location')}
                </Button>
            </div>

            <div className="flex gap-2">
                <Input
                    value={pasted}
                    onChange={(event) => setPasted(event.target.value)}
                    onKeyDown={(event) => {
                        // Enter would submit the whole details form.
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            applyPasted();
                        }
                    }}
                    placeholder={t('Paste a Google Maps link or coordinates')}
                    aria-label={t('Paste a Google Maps link or coordinates')}
                />
                <Button
                    type="button"
                    variant="outline"
                    onClick={applyPasted}
                    disabled={pasted.trim() === ''}
                >
                    {t('Set pin')}
                </Button>
            </div>

            {problem && <p className="text-sm text-destructive">{problem}</p>}
            <InputError message={errors.latitude ?? errors.longitude} />
            {pin && (
                <p className="text-xs text-muted-foreground">
                    {t('Save the details to keep this pin.')}
                </p>
            )}
        </div>
    );
}
