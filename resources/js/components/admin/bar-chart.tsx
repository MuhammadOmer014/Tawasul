import { useState } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Point = { label: string; count: number };

/**
 * A single-series column chart for the daily count of new signups.
 *
 * One hue, thin columns rounded only at the data end, a recessive baseline
 * and gridline, and a tooltip per column. The hit target is the whole column
 * slot, not just the bar, so a zero day can still be hovered.
 */
export function BarChart({
    data,
    height = 180,
}: {
    data: Point[];
    height?: number;
}) {
    const [hovered, setHovered] = useState<number | null>(null);

    const max = Math.max(1, ...data.map((point) => point.count));
    // A clean ceiling for the single gridline, so its label reads well.
    const ceiling = niceCeiling(max);
    const active = hovered === null ? null : data[hovered];

    return (
        <div className="relative">
            <div className="flex items-stretch gap-3">
                <div
                    className="flex flex-col justify-between text-end text-[11px] text-muted-foreground tabular-nums"
                    style={{ height }}
                    aria-hidden
                >
                    <span className="-translate-y-1/2">{ceiling}</span>
                    <span className="-translate-y-1/2">
                        {Math.round(ceiling / 2)}
                    </span>
                    <span className="translate-y-1/2">0</span>
                </div>

                <div className="relative flex-1">
                    {/* Recessive gridlines at the ceiling and halfway. */}
                    <div
                        className="pointer-events-none absolute inset-x-0 top-0 border-t border-dashed border-border"
                        aria-hidden
                    />
                    <div
                        className="pointer-events-none absolute inset-x-0 border-t border-dashed border-border"
                        style={{ top: height / 2 }}
                        aria-hidden
                    />

                    <div
                        className="relative flex items-end border-b border-border"
                        style={{ height }}
                        role="img"
                        aria-label={t(
                            'Daily signups over the last :days days',
                            {
                                days: data.length,
                            },
                        )}
                        onMouseLeave={() => setHovered(null)}
                    >
                        {data.map((point, i) => (
                            <div
                                key={point.label}
                                className="flex h-full flex-1 items-end justify-center px-[1px]"
                                onMouseEnter={() => setHovered(i)}
                            >
                                <div
                                    className={cn(
                                        'w-full max-w-4 rounded-t-[4px] transition-colors',
                                        hovered === null || hovered === i
                                            ? 'bg-foreground'
                                            : 'bg-foreground/20',
                                    )}
                                    style={{
                                        height: `${(point.count / ceiling) * 100}%`,
                                        minHeight: point.count > 0 ? 3 : 0,
                                    }}
                                />
                            </div>
                        ))}
                    </div>

                    {active && hovered !== null && (
                        <div
                            className="pointer-events-none absolute -top-2 z-10 -translate-x-1/2 -translate-y-full rounded-lg border bg-popover px-3 py-2 text-xs whitespace-nowrap shadow-md"
                            style={{
                                left: `${((hovered + 0.5) / data.length) * 100}%`,
                            }}
                        >
                            <div className="text-muted-foreground">
                                {active.label}
                            </div>
                            <div className="mt-0.5 font-semibold tabular-nums">
                                {active.count === 1
                                    ? t(':count signup', {
                                          count: active.count,
                                      })
                                    : t(':count signups', {
                                          count: active.count,
                                      })}
                            </div>
                        </div>
                    )}

                    <div
                        className="mt-2 flex justify-between text-[11px] text-muted-foreground"
                        aria-hidden
                    >
                        <span>{data[0]?.label}</span>
                        <span>{data[Math.floor(data.length / 2)]?.label}</span>
                        <span>{data[data.length - 1]?.label}</span>
                    </div>
                </div>
            </div>

            {/* The same numbers for screen readers. */}
            <table className="sr-only">
                <caption>{t('Daily signups')}</caption>
                <thead>
                    <tr>
                        <th>{t('Day')}</th>
                        <th>{t('Count')}</th>
                    </tr>
                </thead>
                <tbody>
                    {data.map((point) => (
                        <tr key={point.label}>
                            <td>{point.label}</td>
                            <td>{point.count}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function niceCeiling(value: number): number {
    if (value <= 4) {
        return 4;
    }

    const magnitude = 10 ** Math.floor(Math.log10(value));
    const step = [1, 2, 2.5, 5, 10].find((s) => s * magnitude >= value) ?? 10;

    return step * magnitude;
}
