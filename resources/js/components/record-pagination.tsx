import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export type RecordPageLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export default function RecordPagination({
    links,
    labels,
    only,
}: {
    links: RecordPageLink[];
    labels?: { nav: string; previous: string; next: string };
    only?: string[];
}) {
    if (links.length === 0) return null;

    return (
        <nav
            aria-label={labels?.nav ?? 'Record pages'}
            className="flex flex-wrap gap-2 border-t p-3"
        >
            {links.map((link, index) => {
                const label =
                    labels && index === 0
                        ? labels.previous
                        : labels && index === links.length - 1
                          ? labels.next
                          : link.label.replace(/&laquo;|&raquo;/g, '').trim();
                const variant = link.active
                    ? only
                        ? 'secondary'
                        : 'default'
                    : 'outline';
                const key = `${link.label}-${index}`;

                return link.url ? (
                    <Button key={key} asChild variant={variant} size="sm">
                        <Link
                            href={link.url}
                            preserveScroll
                            preserveState={!!only}
                            only={only}
                            aria-current={link.active ? 'page' : undefined}
                        >
                            {label}
                        </Link>
                    </Button>
                ) : (
                    <Button
                        key={key}
                        type="button"
                        variant={variant}
                        size="sm"
                        disabled
                    >
                        {label}
                    </Button>
                );
            })}
        </nav>
    );
}
