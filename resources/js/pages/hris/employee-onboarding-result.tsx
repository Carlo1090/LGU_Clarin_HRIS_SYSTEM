import { downloadEmployeeImportErrors } from '@/lib/employee-import-errors';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { flushSync } from 'react-dom';

type Slip = {
    employee_number: string;
    name: string;
    department: string;
    temporary_password: string;
    expires_at: string;
};

type RejectedRow = { row: number; errors: string[] };

export default function EmployeeOnboardingResult({
    reissued = false,
    created,
    rejected,
    skipped = [],
}: {
    reissued?: boolean;
    created: number;
    rejected: RejectedRow[];
    skipped?: number[];
}) {
    const {
        props: { onboardingCopy: copy, attendanceLocale },
        flash,
    } = usePage<{
        onboardingCopy: Record<string, string>;
        attendanceLocale: string;
    }>();
    const [revealed, setRevealed] = useState<string[]>([]);
    const [printed, setPrinted] = useState(false);
    const [confirmPrint, setConfirmPrint] = useState(false);
    const [printingPasswords, setPrintingPasswords] = useState(false);
    const printButton = useRef<HTMLButtonElement>(null);
    const [leftPage, setLeftPage] = useState(false);
    const slips = leftPage
        ? []
        : ((flash.temporaryPasswordSlips ?? []) as Slip[]);
    const title = reissued ? copy.password_reset : copy.slips_title;
    const skippedRows = new Set(skipped);
    const heldRows = rejected.filter((row) => !skippedRows.has(row.row));
    const dateFormat = new Intl.DateTimeFormat(
        attendanceLocale === 'fil' ? 'fil-PH' : 'en-US',
        {
            timeZone: 'Asia/Manila',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true,
        },
    );

    useEffect(() => {
        const pageHide = () => flushSync(() => setLeftPage(true));
        window.addEventListener('pagehide', pageHide);
        return () => {
            window.removeEventListener('pagehide', pageHide);
        };
    }, []);

    function printSlips() {
        flushSync(() => setPrintingPasswords(true));
        try {
            window.print();
        } finally {
            setPrintingPasswords(false);
            setRevealed([]);
        }
        setConfirmPrint(true);
    }

    return (
        <main className="workspace-page max-w-5xl">
            <Head title={title} />
            <header className="space-y-2 print:hidden">
                <p className="text-sm text-muted-foreground">
                    HRIS / {copy.employee_all} / {title}
                </p>
                <h1 className="text-2xl font-semibold">{title}</h1>
                {slips.length > 0 && !printed ? (
                    <Dialog>
                        <DialogTrigger asChild>
                            <Button type="button" variant="outline">
                                {copy.employee_back}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogTitle>{copy.slips_leave_title}</DialogTitle>
                            <DialogDescription>
                                {copy.slips_notice}
                            </DialogDescription>
                            <div className="flex flex-wrap justify-end gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        {copy.slips_stay}
                                    </Button>
                                </DialogClose>
                                <Button asChild variant="outline">
                                    <Link href="/hris/employees">
                                        {copy.slips_leave}
                                    </Link>
                                </Button>
                            </div>
                        </DialogContent>
                    </Dialog>
                ) : (
                    <Button asChild variant="outline">
                        <Link href="/hris/employees">{copy.employee_back}</Link>
                    </Button>
                )}
            </header>
            {slips.length > 0 && (
                <Alert className="border-warning bg-warning/10 print:hidden">
                    <AlertDescription className="flex flex-wrap items-center gap-3 text-foreground">
                        <p>{copy.slips_notice}</p>
                        <Button
                            ref={printButton}
                            type="button"
                            onClick={printSlips}
                        >
                            {copy.print_password_slips}
                        </Button>
                    </AlertDescription>
                </Alert>
            )}
            <Dialog open={confirmPrint} onOpenChange={setConfirmPrint}>
                <DialogContent
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        printButton.current?.focus();
                    }}
                >
                    <DialogTitle>{copy.slips_confirm_print}</DialogTitle>
                    <DialogDescription>
                        {copy.slips_confirm_print_description}
                    </DialogDescription>
                    <div className="flex flex-wrap justify-end gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                {copy.slips_not_yet}
                            </Button>
                        </DialogClose>
                        <DialogClose asChild>
                            <Button
                                type="button"
                                onClick={() => setPrinted(true)}
                            >
                                {copy.slips_yes}
                            </Button>
                        </DialogClose>
                    </div>
                </DialogContent>
            </Dialog>
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 print:hidden">
                <div className="workspace-panel p-4">
                    <dt>{copy.slips_title}</dt>
                    <dd className="text-xl font-semibold">{created}</dd>
                </div>
                <div className="workspace-panel p-4">
                    <dt>{copy.slips_held}</dt>
                    <dd className="text-xl font-semibold">
                        {heldRows.length ? (
                            <a
                                href="#held-rows"
                                className="underline underline-offset-4"
                            >
                                {heldRows.length}
                            </a>
                        ) : (
                            0
                        )}
                    </dd>
                </div>
                <div className="workspace-panel p-4">
                    <dt>{copy.slips_printed}</dt>
                    <dd className="text-xl font-semibold">
                        {printed ? copy.slips_yes : copy.slips_not_yet}
                    </dd>
                </div>
            </dl>
            {slips.length > 0 && (
                <section data-password-slip-sheet className="space-y-4">
                    <p className="text-sm">{copy.slips_sign_in}</p>
                    {slips.map((slip) => {
                        const visible = revealed.includes(slip.employee_number);
                        return (
                            <article
                                key={slip.employee_number}
                                className="break-inside-avoid rounded-lg border p-4"
                            >
                                <h2 className="font-semibold">{slip.name}</h2>
                                <p>{slip.department}</p>
                                <p>
                                    {copy.slips_username} {slip.employee_number}
                                </p>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span>{copy.temporary_password}</span>
                                    <span className="font-mono print:hidden">
                                        {visible
                                            ? slip.temporary_password
                                            : '••••••••••'}
                                    </span>
                                    {printingPasswords && (
                                        <span className="hidden font-mono print:inline">
                                            {slip.temporary_password}
                                        </span>
                                    )}
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="print:hidden"
                                        aria-pressed={visible}
                                        onClick={() =>
                                            setRevealed((current) =>
                                                visible
                                                    ? current.filter(
                                                          (number) =>
                                                              number !==
                                                              slip.employee_number,
                                                      )
                                                    : [
                                                          ...current,
                                                          slip.employee_number,
                                                      ],
                                            )
                                        }
                                    >
                                        {visible
                                            ? copy.slips_hide
                                            : copy.slips_show}
                                    </Button>
                                </div>
                                <p>
                                    {copy.expires}{' '}
                                    {dateFormat.format(
                                        new Date(
                                            slip.expires_at
                                                .replace(' ', 'T')
                                                .replace(' ', ''),
                                        ),
                                    )}
                                </p>
                            </article>
                        );
                    })}
                    <section className="print:break-before-page">
                        <h2 className="font-semibold">
                            {copy.slips_distribution}
                        </h2>
                        <table className="mt-2 w-full border-collapse text-left text-sm">
                            <thead>
                                <tr>
                                    <th scope="col">{copy.employee_number}</th>
                                    <th scope="col">{copy.bulk_name}</th>
                                    <th scope="col">{copy.slips_signature}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {slips.map((slip) => (
                                    <tr
                                        key={slip.employee_number}
                                        className="border-b"
                                    >
                                        <td className="py-2">
                                            {slip.employee_number}
                                        </td>
                                        <td>{slip.name}</td>
                                        <td>________________</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </section>
                </section>
            )}
            {heldRows.length > 0 && (
                <section
                    id="held-rows"
                    className="workspace-panel space-y-3 p-4 print:hidden"
                >
                    <h2 className="font-semibold">{copy.slips_held}</h2>
                    <ul className="list-disc space-y-1 pl-5 text-sm">
                        {heldRows.map((row) => (
                            <li key={row.row}>
                                {copy.slips_row.replace(
                                    ':row',
                                    String(row.row),
                                )}{' '}
                                {row.errors.join(' ')}
                            </li>
                        ))}
                    </ul>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => downloadEmployeeImportErrors(heldRows)}
                    >
                        {copy.bulk_download_errors}
                    </Button>
                </section>
            )}
        </main>
    );
}
