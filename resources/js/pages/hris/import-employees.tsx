import { downloadEmployeeImportErrors } from '@/lib/employee-import-errors';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogDescription,
    DialogTrigger,
} from '@/components/ui/dialog';
import { attendanceStatusStyles } from '@/components/attendance-workspace-controls';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/hris/resources';

type PreviewRow = {
    row: number;
    employee_number: string;
    name: string;
    avatar?: string | null;
    department: string;
    position: string;
    status: string;
    profile_action: string;
    account_action: string;
    username: string;
    result: Exclude<Result, 'all'>;
    errors: string[];
};
type Result = 'all' | 'ready' | 'skipped' | 'held';
type TemplateColumn = { key: string; label: string };

export default function ImportEmployees({
    rows = [],
    counts,
    token,
    statusOptions = ['active', 'on leave', 'inactive', 'terminated'],
    columns = [],
}: {
    rows?: PreviewRow[];
    counts: Record<Result, number>;
    token?: string;
    statusOptions?: string[];
    columns?: TemplateColumn[];
}) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const [filter, setFilter] = useState<Result>('all');
    const results = ['all', 'ready', 'skipped', 'held'] as const;
    const [previewed, setPreviewed] = useState(Boolean(token));
    const [editTemplate, setEditTemplate] = useState(false);
    const upload = useForm<{ file: File | null }>({ file: null });
    const apply = useForm({
        token: token ?? '',
        password: '',
    });
    const templateForm = useForm({
        columns,
        status_options: statusOptions.join('\n'),
    });
    const [newColumn, setNewColumn] = useState('');
    const requiredColumns = [
        'employee_number',
        'first_name',
        'last_name',
        'department',
        'employment_status',
    ];

    function preview(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!upload.data.file) {
            upload.setError('file', copy.bulk_choose_first);
            return;
        }
        setFilter('all');
        upload.post('/hris/employees/import/preview', {
            forceFormData: true,
            onSuccess: () => setPreviewed(true),
        });
    }

    function commit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        apply.transform((data) => ({ ...data, token: token ?? '' }));
        apply.post('/hris/employees/import', {
            onFinish: () => apply.reset('password'),
        });
    }

    function saveTemplate() {
        templateForm.transform((data) => ({
            ...data,
            status_options: data.status_options
                .split(/\r?\n/)
                .map((status) => status.trim())
                .filter(Boolean),
        }));
        templateForm.put('/hris/employees/import/template', {
            onSuccess: () => setEditTemplate(false),
        });
    }

    return (
        <>
            <Head title={copy.bulk_title} />
            <main className="workspace-page">
                <header className="space-y-2">
                    <p className="text-sm text-muted-foreground">
                        HRIS / {copy.bulk_title}
                    </p>
                    <h1 className="text-2xl font-semibold">
                        {copy.bulk_title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {copy.bulk_description}
                    </p>
                    <Button asChild variant="outline">
                        <Link href={index('employees')}>
                            <ArrowLeft aria-hidden="true" />
                            {copy.employee_back}
                        </Link>
                    </Button>
                </header>
                <Dialog open={editTemplate} onOpenChange={setEditTemplate}>
                    <section className="workspace-panel space-y-3 p-4">
                        <h2 className="text-lg font-semibold">
                            1. {copy.bulk_template}
                        </h2>
                        {([true, false] as const).map((required) => (
                            <div key={String(required)}>
                                <p className="mb-1 text-sm font-medium">
                                    {
                                        copy[
                                            required
                                                ? 'bulk_required_columns'
                                                : 'bulk_optional_columns'
                                        ]
                                    }
                                </p>
                                <ul className="flex flex-wrap gap-2">
                                    {columns
                                        .filter(
                                            (column) =>
                                                requiredColumns.includes(
                                                    column.key,
                                                ) === required,
                                        )
                                        .map((column) => (
                                            <li
                                                key={column.key}
                                                className={`rounded-full px-2 py-1 text-xs font-medium ${required ? 'bg-primary text-primary-foreground' : 'bg-muted'}`}
                                            >
                                                {column.label}
                                            </li>
                                        ))}
                                </ul>
                            </div>
                        ))}
                        <p className="text-sm text-muted-foreground">
                            {copy.bulk_tip}
                        </p>
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <a href="/hris/employees/import/template">
                                    {copy.bulk_download_template}
                                </a>
                            </Button>
                            <DialogTrigger asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        templateForm.clearErrors();
                                        templateForm.setData({
                                            columns,
                                            status_options:
                                                statusOptions.join('\n'),
                                        });
                                        setNewColumn('');
                                    }}
                                >
                                    {copy.bulk_edit_template}
                                </Button>
                            </DialogTrigger>
                        </div>
                    </section>
                    <DialogContent className="sm:max-w-2xl">
                        <div>
                            <DialogTitle>{copy.bulk_edit_template}</DialogTitle>
                            <DialogDescription className="mt-1">
                                {copy.bulk_template_help}
                            </DialogDescription>
                        </div>
                        <div className="max-h-72 space-y-2 overflow-y-auto pr-1">
                            {templateForm.data.columns.map((column, index) => (
                                <div
                                    key={`${column.key}-${index}`}
                                    className="flex items-center gap-2"
                                >
                                    <Input
                                        aria-label={`Column ${index + 1} name`}
                                        value={column.label}
                                        onChange={(event) =>
                                            templateForm.setData(
                                                'columns',
                                                templateForm.data.columns.map(
                                                    (item, itemIndex) =>
                                                        itemIndex === index
                                                            ? {
                                                                  ...item,
                                                                  label: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : item,
                                                ),
                                            )
                                        }
                                    />
                                    {requiredColumns.includes(column.key) ? (
                                        <span className="text-xs text-muted-foreground">
                                            Required
                                        </span>
                                    ) : (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                templateForm.setData(
                                                    'columns',
                                                    templateForm.data.columns.filter(
                                                        (_, itemIndex) =>
                                                            itemIndex !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            Remove
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                        <div className="flex gap-2">
                            <Input
                                aria-label="New column name"
                                placeholder="Add a column"
                                value={newColumn}
                                onChange={(event) =>
                                    setNewColumn(event.target.value)
                                }
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter') {
                                        event.preventDefault();
                                        if (newColumn.trim()) {
                                            templateForm.setData('columns', [
                                                ...templateForm.data.columns,
                                                {
                                                    key: '',
                                                    label: newColumn.trim(),
                                                },
                                            ]);
                                            setNewColumn('');
                                        }
                                    }
                                }}
                            />
                            <Button
                                type="button"
                                variant="outline"
                                disabled={!newColumn.trim()}
                                onClick={() => {
                                    templateForm.setData('columns', [
                                        ...templateForm.data.columns,
                                        {
                                            key: '',
                                            label: newColumn.trim(),
                                        },
                                    ]);
                                    setNewColumn('');
                                }}
                            >
                                Add column
                            </Button>
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="status-options">
                                Employment Status choices
                            </Label>
                            <textarea
                                id="status-options"
                                value={templateForm.data.status_options}
                                onChange={(event) =>
                                    templateForm.setData(
                                        'status_options',
                                        event.target.value,
                                    )
                                }
                                className="min-h-20 w-full rounded-md border bg-background p-3 text-sm"
                            />
                            <p className="text-xs text-muted-foreground">
                                One choice per line; up to 8 choices, 30
                                characters each.
                            </p>
                        </div>
                        <div role="alert">
                            {Object.entries(templateForm.errors).map(
                                ([field, message]) => (
                                    <InputError key={field} message={message} />
                                ),
                            )}
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditTemplate(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="button"
                                disabled={templateForm.processing}
                                onClick={saveTemplate}
                            >
                                Save template
                            </Button>
                        </div>
                    </DialogContent>
                </Dialog>
                <form
                    onSubmit={preview}
                    className="workspace-panel space-y-4 p-4"
                >
                    <h2 className="text-lg font-semibold">
                        2. {copy.bulk_workbook}
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="space-y-2 md:col-span-2">
                            <Label htmlFor="employee-file">
                                {copy.bulk_file}
                            </Label>
                            <Input
                                id="employee-file"
                                type="file"
                                accept=".xlsx"
                                onChange={(event) => {
                                    setPreviewed(false);
                                    upload.clearErrors('file');
                                    upload.setData(
                                        'file',
                                        event.target.files?.[0] ?? null,
                                    );
                                }}
                            />
                            {upload.data.file && (
                                <div className="flex items-center gap-3 text-sm">
                                    <span className="truncate">
                                        {upload.data.file.name}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            setPreviewed(false);
                                            upload.setData('file', null);
                                            const input =
                                                document.getElementById(
                                                    'employee-file',
                                                ) as HTMLInputElement | null;
                                            if (input) input.value = '';
                                        }}
                                    >
                                        Remove file
                                    </Button>
                                </div>
                            )}
                            <InputError message={upload.errors.file} />
                        </div>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {copy.bulk_preview_help}
                    </p>
                    <Button
                        variant={previewed && token ? 'outline' : 'default'}
                        disabled={upload.processing}
                    >
                        {upload.processing
                            ? copy.bulk_checking
                            : copy.bulk_preview}
                    </Button>
                </form>
                {previewed && token && (
                    <section className="workspace-panel space-y-4 p-4">
                        <h2 className="text-lg font-semibold">
                            3. {copy.bulk_review}
                        </h2>
                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            {results.map((key) => (
                                <div
                                    key={key}
                                    className="rounded-md border p-3"
                                >
                                    <p className="text-sm text-muted-foreground">
                                        {copy[`bulk_count_${key}`]}
                                    </p>
                                    <p className="text-xl font-semibold tabular-nums">
                                        {counts[key]}
                                    </p>
                                </div>
                            ))}
                        </div>
                        <div
                            role="group"
                            aria-label={copy.bulk_result}
                            className="flex flex-wrap gap-2"
                        >
                            {results.map((key) => (
                                <Button
                                    key={key}
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    aria-pressed={filter === key}
                                    className="aria-pressed:border-primary"
                                    onClick={() => setFilter(key)}
                                >
                                    {copy[`bulk_filter_${key}`]}
                                </Button>
                            ))}
                        </div>
                        <div className="overflow-x-auto rounded-md border">
                            <table className="w-full text-left text-sm [&_td]:p-3 [&_th]:p-3">
                                <thead className="workspace-table-head">
                                    <tr>
                                        {[
                                            copy.employee_number,
                                            copy.bulk_name,
                                            copy.employee_department,
                                            copy.bulk_result,
                                            copy.bulk_note,
                                        ].map((heading) => (
                                            <th key={heading} scope="col">
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows
                                        .filter(
                                            (row) =>
                                                filter === 'all' ||
                                                filter === row.result,
                                        )
                                        .map((row) => (
                                            <tr
                                                key={row.row}
                                                className="border-t align-top"
                                            >
                                                <td>{row.employee_number}</td>
                                                <td className="font-medium">
                                                    {row.name}
                                                </td>
                                                <td>{row.department}</td>
                                                <td>
                                                    <span
                                                        className={`rounded-full px-2 py-1 text-xs font-medium whitespace-nowrap ${attendanceStatusStyles[row.result === 'ready' ? 'complete' : row.result === 'held' ? 'review' : 'empty']}`}
                                                    >
                                                        {
                                                            copy[
                                                                `bulk_filter_${row.result}`
                                                            ]
                                                        }
                                                    </span>
                                                </td>
                                                <td>
                                                    {row.result === 'skipped'
                                                        ? copy.bulk_existing_number
                                                        : row.errors.join(' ')}
                                                </td>
                                            </tr>
                                        ))}
                                    {counts[filter] === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="text-center text-muted-foreground"
                                            >
                                                {copy.bulk_no_rows}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {copy.bulk_review_help}
                        </p>
                        <form
                            onSubmit={commit}
                            className="flex flex-wrap items-end gap-3"
                        >
                            <InputError message={apply.errors.token} />
                            <label className="space-y-1 text-sm">
                                <span>{copy.bulk_current_password}</span>
                                <Input
                                    type="password"
                                    autoComplete="current-password"
                                    value={apply.data.password}
                                    onChange={(event) =>
                                        apply.setData(
                                            'password',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={apply.errors.password} />
                            </label>
                            <Button
                                disabled={
                                    apply.processing || counts.ready === 0
                                }
                            >
                                {apply.processing
                                    ? copy.bulk_creating
                                    : copy.bulk_create_count.replace(
                                          ':count',
                                          String(counts.ready),
                                      )}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    document
                                        .getElementById('employee-file')
                                        ?.click()
                                }
                            >
                                {copy.bulk_different_file}
                            </Button>
                            {counts.held > 0 && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        downloadEmployeeImportErrors(
                                            rows.filter(
                                                (row) => row.result === 'held',
                                            ),
                                        )
                                    }
                                >
                                    {copy.bulk_download_errors}
                                </Button>
                            )}
                        </form>
                    </section>
                )}
            </main>
        </>
    );
}
