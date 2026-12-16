export type LeaveCreditRow = {
    code: string;
    label: string;
    basis: string;
    eligible: boolean;
    entitled: number;
    held: number;
    balance: number;
    typeIds: number[];
};

const formatDays = (value: number) => value.toFixed(3);

export default function LeaveRequestCredits({
    onBehalf,
    hasApplicant,
    rows,
    selection,
    requested,
}: {
    onBehalf: boolean;
    hasApplicant: boolean;
    rows?: LeaveCreditRow[];
    selection?: number;
    requested: number;
}) {
    const selected = rows?.find(
        ({ typeIds }) => selection !== undefined && typeIds.includes(selection),
    );
    const account =
        selected?.code === 'forced'
            ? rows?.find(({ code }) => code === 'vacation')
            : selected;
    const remaining = account
        ? Math.round((account.balance - requested) * 1000) / 1000
        : 0;

    return (
        <aside
            aria-labelledby="leave-credit-heading"
            className="min-w-0 rounded-lg border bg-muted/30 p-4 lg:col-start-2"
        >
            <h3
                id="leave-credit-heading"
                className="mb-3 text-sm font-semibold"
            >
                {onBehalf ? 'Employee credits' : 'Your credits'}
            </h3>
            <div aria-live="polite" className="space-y-3 text-sm">
                {!hasApplicant ? (
                    <p className="text-muted-foreground">
                        Select an employee to see their credits.
                    </p>
                ) : !rows ? (
                    <p className="text-muted-foreground">Loading credits...</p>
                ) : (
                    <>
                        <ul className="space-y-1">
                            {rows.map((row) => (
                                <li
                                    key={row.code}
                                    className={
                                        'grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-2 rounded-md border p-2 ' +
                                        (row === selected
                                            ? 'border-primary bg-primary/10 '
                                            : 'border-transparent ') +
                                        (row.eligible
                                            ? ''
                                            : 'text-muted-foreground')
                                    }
                                >
                                    <div>
                                        <span className="font-medium">
                                            {row.label}
                                        </span>
                                        {row === selected && (
                                            <span className="ml-1 text-xs">
                                                Selected
                                            </span>
                                        )}
                                        {row.code === 'forced' && (
                                            <span className="block text-xs text-muted-foreground">
                                                Charged to Vacation
                                            </span>
                                        )}
                                    </div>
                                    <span className="text-right tabular-nums">
                                        {!row.eligible
                                            ? 'Not eligible'
                                            : row.basis === 'monthly'
                                              ? formatDays(row.balance) +
                                                ' days'
                                              : formatDays(row.balance) +
                                                ' of ' +
                                                formatDays(row.entitled) +
                                                ' left'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        {!selection ? (
                            <p className="text-muted-foreground">
                                Pick a leave type to see your days left.
                            </p>
                        ) : !selected ? (
                            <p>This leave type does not use credits</p>
                        ) : !selected.eligible ? (
                            <p>
                                Not eligible. Choose another leave type to
                                submit.
                            </p>
                        ) : (
                            account && (
                                <div className="space-y-2 border-t pt-3">
                                    <h4 className="font-medium">
                                        {selected.code === 'forced'
                                            ? 'Vacation credits'
                                            : selected.label + ' credits'}
                                    </h4>
                                    <dl className="grid grid-cols-[minmax(0,1fr)_auto] gap-x-2 gap-y-1 tabular-nums">
                                        <dt>Balance</dt>
                                        <dd>
                                            {formatDays(
                                                account.balance + account.held,
                                            )}
                                        </dd>
                                        {account.held > 0 && (
                                            <>
                                                <dt>On hold</dt>
                                                <dd>
                                                    {formatDays(account.held)}
                                                </dd>
                                            </>
                                        )}
                                        <dt>This application</dt>
                                        <dd>{formatDays(requested)}</dd>
                                        {remaining >= 0 && (
                                            <>
                                                <dt>Remaining</dt>
                                                <dd>{formatDays(remaining)}</dd>
                                            </>
                                        )}
                                        {selected.code === 'forced' && (
                                            <>
                                                <dt>
                                                    Mandatory / Forced days left
                                                    this year
                                                </dt>
                                                <dd>
                                                    {formatDays(
                                                        selected.balance,
                                                    )}
                                                </dd>
                                            </>
                                        )}
                                    </dl>
                                    {remaining < 0 && (
                                        <p className="text-muted-foreground">
                                            <strong className="text-foreground">
                                                Short by{' '}
                                                {formatDays(-remaining)} days.
                                            </strong>{' '}
                                            Use the Leave Without Pay checkbox
                                            in Leave dates to cover the
                                            shortfall.
                                        </p>
                                    )}
                                </div>
                            )
                        )}
                    </>
                )}
            </div>
        </aside>
    );
}
