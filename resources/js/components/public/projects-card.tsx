import {
    Activity,
    Briefcase,
    ChevronRight,
    Globe,
    Square,
    Star,
    Zap,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import EmptyNote from '@/components/public/empty-note';
import { listRow, listRowLink, RowBadge } from '@/components/public/list-row';
import SectionCard from '@/components/public/section-card';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PublicProfileProject } from '@/types/public-profile';

type Props = {
    projects: PublicProfileProject[];
};

const icons: Record<string, LucideIcon> = {
    square: Square,
    zap: Zap,
    activity: Activity,
    star: Star,
    briefcase: Briefcase,
    globe: Globe,
};

/** How many rows show before "View all" is offered. */
const PREVIEW = 4;

/**
 * The coloured badge at the start of a project row: its icon, or its initial.
 */
function Badge({ project }: { project: PublicProfileProject }) {
    const Icon = project.icon ? icons[project.icon] : undefined;

    return (
        <RowBadge colour={project.colour ?? '#111827'} className="text-white">
            {Icon ? <Icon className="size-5" /> : project.initial}
        </RowBadge>
    );
}

export default function ProjectsCard({ projects }: Props) {
    const [expanded, setExpanded] = useState(false);

    const visible = expanded ? projects : projects.slice(0, PREVIEW);

    return (
        <SectionCard
            title={t('Projects')}
            action={
                projects.length > PREVIEW
                    ? {
                          label: expanded ? t('Show less') : t('View all'),
                          onClick: () => setExpanded((current) => !current),
                      }
                    : undefined
            }
        >
            {projects.length === 0 && (
                <EmptyNote>{t('No projects added yet.')}</EmptyNote>
            )}

            <ul className="space-y-3">
                {visible.map((project) => {
                    const body = (
                        <>
                            <Badge project={project} />

                            <span className="min-w-0 flex-1">
                                <span className="block font-medium">
                                    {project.name}
                                </span>
                                {project.description && (
                                    <span className="block text-sm text-muted-foreground">
                                        {project.description}
                                    </span>
                                )}
                            </span>

                            {project.url && (
                                <ChevronRight
                                    aria-hidden
                                    className="size-5 shrink-0 text-muted-foreground"
                                />
                            )}
                        </>
                    );

                    return (
                        <li key={project.id}>
                            {project.url ? (
                                <a
                                    href={project.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={cn(listRow, listRowLink)}
                                >
                                    {body}
                                </a>
                            ) : (
                                <div className={listRow}>{body}</div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </SectionCard>
    );
}
