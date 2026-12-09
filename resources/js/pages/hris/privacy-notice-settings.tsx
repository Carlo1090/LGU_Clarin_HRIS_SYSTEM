import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import WorkspaceHeader from '@/components/workspace-header';
import { Head, Link, useForm } from '@inertiajs/react';

type PrivacyNotice = {
    content: string;
    version: number | null;
    isPlaceholder: boolean;
};

type NoticeHistory = {
    version: number;
    content: string;
    isDevelopmentPlaceholder: boolean;
    createdBy: string | null;
    createdAt: string | null;
};

export default function PrivacyNoticeSettings({
    notice,
    history,
    allowDevelopmentPlaceholder,
}: {
    notice: PrivacyNotice;
    history: NoticeHistory[];
    allowDevelopmentPlaceholder: boolean;
}) {
    const form = useForm({
        privacy_notice: notice.content,
        privacy_notice_is_placeholder: notice.isPlaceholder,
    });

    return (
        <>
            <Head title="Employee privacy notice" />
            <main className="workspace-page">
                <WorkspaceHeader
                    title="Employee privacy notice"
                    description="Publish the notice employees must review before submitting profile changes."
                >
                    <Button asChild variant="outline">
                        <Link href="/hris/profile-review">Profile review</Link>
                    </Button>
                </WorkspaceHeader>

                <section className="workspace-panel space-y-4 p-5">
                    <div className="space-y-2">
                        <h2 className="font-semibold">
                            {notice.version === null
                                ? 'No versioned notice published'
                                : `Current version ${notice.version}`}
                        </h2>
                        {notice.version === null && notice.content !== '' && (
                            <p
                                className="rounded-md border border-amber-500 p-3 text-sm"
                                role="status"
                            >
                                Legacy notice text is available but has not been
                                versioned. Publishing it here creates the first
                                version.
                            </p>
                        )}
                        <p className="text-sm text-muted-foreground">
                            Use DPO-approved wording. Publishing a changed
                            notice creates a new version, which employees must
                            accept before submitting their profiles.
                        </p>
                    </div>

                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put('/hris/profile-review/privacy-notice', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <label className="block space-y-2 text-sm">
                            <span className="font-medium">
                                Employee privacy notice
                            </span>
                            <textarea
                                id="privacy_notice"
                                required
                                maxLength={4000}
                                rows={12}
                                value={form.data.privacy_notice}
                                onChange={(event) =>
                                    form.setData(
                                        'privacy_notice',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(
                                    form.errors.privacy_notice,
                                )}
                                aria-describedby={
                                    form.errors.privacy_notice
                                        ? 'privacy-notice-error'
                                        : 'privacy-notice-hint'
                                }
                                className="w-full rounded-md border bg-background p-3"
                            />
                            <span
                                id="privacy-notice-hint"
                                className="block text-xs text-muted-foreground"
                            >
                                Maximum 4,000 characters.
                            </span>
                            <InputError
                                id="privacy-notice-error"
                                message={form.errors.privacy_notice}
                                role="alert"
                            />
                        </label>

                        <div className="space-y-2">
                            <label className="flex items-start gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={
                                        form.data.privacy_notice_is_placeholder
                                    }
                                    disabled={
                                        !allowDevelopmentPlaceholder &&
                                        !form.data.privacy_notice_is_placeholder
                                    }
                                    onChange={(event) =>
                                        form.setData(
                                            'privacy_notice_is_placeholder',
                                            event.target.checked,
                                        )
                                    }
                                />
                                <span>Mark as a development placeholder</span>
                            </label>
                            <p className="text-xs text-muted-foreground">
                                Placeholders are allowed only in local and test
                                environments. They cannot be published in
                                production.
                            </p>
                            <InputError
                                message={
                                    form.errors.privacy_notice_is_placeholder
                                }
                                role="alert"
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? <Spinner /> : null}
                                {form.processing
                                    ? 'Publishing...'
                                    : 'Publish notice'}
                            </Button>
                            {form.recentlySuccessful && (
                                <p role="status" className="text-sm">
                                    Notice saved.
                                </p>
                            )}
                        </div>
                    </form>
                </section>

                {history.length > 0 && (
                    <section className="workspace-panel space-y-4 p-5">
                        <h2 className="font-semibold">
                            Notice version history
                        </h2>
                        <div className="space-y-3">
                            {history.map((item) => (
                                <article
                                    className="rounded-md border p-3"
                                    key={item.version}
                                >
                                    <h3 className="text-sm font-medium">
                                        Version {item.version}
                                        {item.isDevelopmentPlaceholder
                                            ? ' · Development placeholder'
                                            : ''}
                                    </h3>
                                    <p className="text-xs text-muted-foreground">
                                        {item.createdBy ?? 'Unknown'} ·{' '}
                                        {item.createdAt
                                            ? new Date(
                                                  item.createdAt,
                                              ).toLocaleString('en-PH', {
                                                  timeZone: 'Asia/Manila',
                                              })
                                            : 'Time unavailable'}
                                    </p>
                                    <p className="mt-2 text-sm whitespace-pre-line">
                                        {item.content}
                                    </p>
                                </article>
                            ))}
                        </div>
                    </section>
                )}
            </main>
        </>
    );
}
