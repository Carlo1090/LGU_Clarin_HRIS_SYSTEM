import type { DashboardAnalytics, DashboardMetric } from '@/types/dashboard';
import type { Workbook, Worksheet } from 'exceljs';

type ReportRow = [string, ...number[]];

const colors = ['#167248', '#2366AD', '#AE501B', '#7340A4'];
const countFormat = '#,##0';
const currencyFormat = '"₱"#,##0.00';

function formatHeader(sheet: Worksheet, rowNumber: number) {
    sheet.getRow(rowNumber).eachCell((cell) => {
        cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FF174934' },
        };
    });
}

function addTable(
    sheet: Worksheet,
    name: string,
    headers: string[],
    rows: (string | number)[][],
    numberFormats: Record<number, string> = {},
    filter = false,
) {
    const firstRow = sheet.rowCount + 2;
    sheet.addTable({
        name,
        ref: `A${firstRow}`,
        columns: headers.map((name) => ({ name, filterButton: filter })),
        rows,
        style: { theme: 'TableStyleMedium4', showRowStripes: true },
    });
    sheet.getRow(firstRow).height = 32;
    formatHeader(sheet, firstRow);
    rows.forEach((values, index) => {
        const row = sheet.getRow(firstRow + index + 1);
        const estimatedLines = Math.max(
            1,
            ...values.map((value, column) =>
                typeof value === 'string'
                    ? value
                          .split(/\r?\n/)
                          .reduce(
                              (lines, line) =>
                                  lines +
                                  Math.max(
                                      1,
                                      Math.ceil(
                                          line.length /
                                              ((sheet.getColumn(column + 1)
                                                  .width ?? 17) -
                                                  4),
                                      ),
                                  ),
                              0,
                          )
                    : 1,
            ),
        );
        row.height = Math.min(409, 8 + 15 * estimatedLines);
        row.eachCell({ includeEmpty: true }, (cell, column) => {
            cell.numFmt = numberFormats[column] ?? 'General';
            if (index % 2 === 0) {
                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: { argb: 'FFF0F6F2' },
                };
            }
            cell.border = {
                bottom: { style: 'thin', color: { argb: 'FFDCE8E0' } },
            };
        });
    });
    if (!rows.length) {
        const empty = sheet.addRow(['No records in this period.']);
        sheet.mergeCells(empty.number, 1, empty.number, headers.length);
    }
}

function addChart(
    workbook: Workbook,
    sheet: Worksheet,
    title: string,
    series: string[],
    rows: ReportRow[],
    currency: boolean,
) {
    if (!rows.length) return;

    const width = 360;
    const barHeight = 14;
    const groupHeight = 24 + series.length * barHeight;
    const height = rows.length * groupHeight + 16;
    const canvas = document.createElement('canvas');
    canvas.width = width * 2;
    canvas.height = height * 2;
    const context = canvas.getContext('2d');
    if (!context) return;

    const max = rows.reduce(
        (largest, [, ...values]) =>
            values.reduce(
                (peak, value) => Math.max(peak, Math.abs(value)),
                largest,
            ),
        1,
    );
    const hasNegative = rows.some(([, ...values]) =>
        values.some((value) => value < 0),
    );
    const plotLeft = 12;
    const plotWidth = 240;
    const zero = plotLeft + (hasNegative ? plotWidth / 2 : 0);
    const scale = plotWidth / (max * (hasNegative ? 2 : 1));
    const format = new Intl.NumberFormat(
        'en-PH',
        currency
            ? { style: 'currency', currency: 'PHP', maximumFractionDigits: 2 }
            : { maximumFractionDigits: 2 },
    );

    context.scale(2, 2);
    context.fillStyle = '#FFFFFF';
    context.fillRect(0, 0, width, height);
    rows.forEach(([label, ...values], index) => {
        const top = 16 + index * groupHeight;
        context.font = 'bold 13px Arial, sans-serif';
        context.fillStyle = '#183028';
        context.fillText(label, plotLeft, top, width - 24);
        context.font = '11px Arial, sans-serif';
        values.forEach((value, seriesIndex) => {
            const y = top + 6 + seriesIndex * barHeight;
            const length = value * scale;
            context.fillStyle = colors[seriesIndex % colors.length];
            context.fillRect(
                zero + Math.min(0, length),
                y,
                Math.abs(length),
                9,
            );
            context.fillStyle = '#183028';
            context.fillText(
                format.format(value),
                plotLeft + plotWidth + 8,
                y + 8,
                86,
            );
        });
    });

    const heading = sheet.getRow(sheet.rowCount + 2);
    heading.getCell(1).value = title;
    sheet.mergeCells(heading.number, 1, heading.number, 4);
    heading.height = 26;
    formatHeader(sheet, heading.number);
    const legend = series.length > 1 ? sheet.addRow(series) : heading;
    if (series.length > 1) {
        legend.height = 32;
        formatHeader(sheet, legend.number);
        legend.eachCell((cell, column) => {
            cell.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: {
                    argb:
                        'FF' +
                        colors[(column - 1) % colors.length]
                            .slice(1)
                            .toUpperCase(),
                },
            };
        });
    }
    const image = workbook.addImage({
        base64: canvas.toDataURL('image/png'),
        extension: 'png',
    });
    sheet.addImage(image, {
        tl: { col: 0, row: legend.number },
        ext: { width, height },
        editAs: 'oneCell',
    });
    // Include the drawing in print output even when it extends below the data.
    const lastRow = legend.number + Math.ceil(height / ((20 * 96) / 72));
    sheet.getRow(lastRow).height = 20;
}

export async function downloadDashboardReport(
    cards: DashboardMetric[],
    analytics: DashboardAnalytics,
    statusLabel: (status: string) => string,
) {
    const { default: ExcelJS } = await import('exceljs');
    const workbook = new ExcelJS.Workbook();
    const sheet = workbook.addWorksheet('Dashboard Report', {
        views: [{ state: 'frozen', ySplit: 3, showGridLines: false }],
        pageSetup: {
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
            orientation: 'landscape',
        },
        properties: { defaultRowHeight: 20 },
    });
    const widths = [32, 25, 19, 21, 19, 17];
    sheet.columns = widths.map((width) => ({
        width,
        style: { alignment: { vertical: 'middle', wrapText: true } },
    }));
    sheet.addRows([
        ['LGU Clarin HRIS dashboard'],
        ['Scope', analytics.scope],
        ['Reporting period', analytics.period.label],
    ]);
    sheet.mergeCells('A1:F1');
    sheet.mergeCells('B2:F2');
    sheet.mergeCells('B3:F3');
    sheet.getRow(1).height = 28;
    sheet.getCell('A2').font = sheet.getCell('A3').font = { bold: true };
    formatHeader(sheet, 1);

    addTable(
        sheet,
        'CurrentMetrics',
        ['Current metric', 'Value'],
        cards.map(({ label, value }) => [label, value]),
    );

    const sections: {
        name: string;
        title: string;
        series: string[];
        rows: ReportRow[];
        currency?: boolean;
    }[] = [
        {
            name: 'DistributionData',
            title: analytics.distribution.title,
            series: ['Count'],
            rows: analytics.distribution.data.map(({ label, value }) => [
                label,
                value,
            ]),
        },
        {
            name: 'TrendData',
            title: analytics.bars.title,
            series: analytics.bars.series.map(({ label }) => label),
            rows: analytics.bars.data.map((item) => [
                item.period,
                ...analytics.bars.series.map(({ key }) =>
                    Number(item[key] ?? 0),
                ),
            ]),
            currency: analytics.bars.currency,
        },
        {
            name: 'ActivityData',
            title: analytics.activity.title,
            series: ['Count'],
            rows: analytics.activity.data.map((item) => [
                item.period,
                Number(item.value ?? 0),
            ]),
        },
    ];
    for (const { name, title, series, rows, currency } of sections) {
        const formats = Object.fromEntries(
            series.map((_, index) => [
                index + 2,
                currency ? currencyFormat : countFormat,
            ]),
        );
        addTable(sheet, name, [title, ...series], rows, formats);
    }

    const recordTitle = sheet.getRow(sheet.rowCount + 2);
    recordTitle.getCell(1).value = analytics.records.title;
    recordTitle.height = 26;
    sheet.mergeCells(recordTitle.number, 1, recordTitle.number, 6);
    formatHeader(sheet, recordTitle.number);
    const description = sheet.addRow([analytics.records.description]);
    description.height = 30;
    sheet.mergeCells(description.number, 1, description.number, 6);
    addTable(
        sheet,
        'ReportRecords',
        [
            'Reference',
            'Name / record',
            'Type',
            'Date',
            'Status',
            analytics.records.valueLabel,
        ],
        analytics.records.data.map((row) => [
            row.reference,
            row.subject,
            row.description,
            row.date ?? '',
            statusLabel(row.status),
            row.value,
        ]),
        { 6: '#,##0.##' },
        true,
    );

    for (const { title, series, rows, currency } of sections) {
        addChart(workbook, sheet, title, series, rows, currency ?? false);
    }
    sheet.pageSetup.printArea = `A1:F${sheet.rowCount}`;

    const buffer = await workbook.xlsx.writeBuffer();
    const url = URL.createObjectURL(
        new Blob([buffer], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        }),
    );
    const link = document.createElement('a');
    link.href = url;
    link.download = `clarin-dashboard-${analytics.period.start}-${analytics.period.end}.xlsx`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
