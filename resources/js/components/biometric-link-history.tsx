import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { formatBiometricDate } from '@/lib/biometric-link-dates';

type HistoryLink = {
    id: number;
    biometric_id: number;
    employee: string;
    from: string | null;
    to: string | null;
    recorder: string | null;
    closed_by: string | null;
};

export default function BiometricLinkHistory({
    employeeId,
    conflictingId,
}: {
    employeeId: number;
    conflictingId?: string;
}) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const [open, setOpen] = useState(false);
    const [rows, setRows] = useState<HistoryLink[] | null>(null);
    const [failed, setFailed] = useState(false);
    const url = `/hris/employees/${employeeId}/biometric-id/history${conflictingId ? `?biometric_id=${encodeURIComponent(conflictingId)}` : ''}`;

    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        void fetch(url, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) throw new Error('History request failed');
                return response.json() as Promise<HistoryLink[]>;
            })
            .then(setRows)
            .catch(() => {
                if (!controller.signal.aborted) setFailed(true);
            });
        return () => controller.abort();
    }, [open, url]);

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (value) {
                    setRows(null);
                    setFailed(false);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button
                    type="button"
                    size="sm"
                    variant={conflictingId ? 'link' : 'ghost'}
                >
                    {conflictingId
                        ? copy.biometric_view_history
                        : copy.biometric_history}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-3xl">
                <DialogTitle>{copy.biometric_history}</DialogTitle>
                <DialogDescription>
                    {copy.biometric_history_description}
                </DialogDescription>
                {failed ? (
                    <p role="alert" className="text-destructive">
                        {copy.biometric_history_failed}
                    </p>
                ) : rows === null ? (
                    <p role="status">{copy.biometric_history_loading}</p>
                ) : rows.length === 0 ? (
                    <p>{copy.biometric_history_empty}</p>
                ) : (
                    <div className="max-h-[55vh] overflow-auto">
                        <table className="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                            <thead>
                                <tr>
                                    <th scope="col">
                                        {copy.employee_biometric_id}
                                    </th>
                                    <th scope="col">
                                        {copy.biometric_history_employee}
                                    </th>
                                    <th scope="col">
                                        {copy.biometric_history_from}
                                    </th>
                                    <th scope="col">
                                        {copy.biometric_history_to}
                                    </th>
                                    <th scope="col">
                                        {copy.biometric_history_recorder}
                                    </th>
                                    <th scope="col">
                                        {copy.biometric_history_closed_by}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.id} className="border-t">
                                        <td>{row.biometric_id}</td>
                                        <td>{row.employee}</td>
                                        <td>
                                            {row.from
                                                ? formatBiometricDate(
                                                      row.from,
                                                      true,
                                                  )
                                                : copy.biometric_unknown_start}
                                        </td>
                                        <td>
                                            {row.to
                                                ? formatBiometricDate(
                                                      row.to,
                                                      true,
                                                  )
                                                : copy.biometric_now}
                                        </td>
                                        <td>
                                            {row.recorder ??
                                                copy.biometric_unknown_recorder}
                                        </td>
                                        <td>
                                            {row.to
                                                ? (row.closed_by ??
                                                  copy.biometric_unknown_recorder)
                                                : ''}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
