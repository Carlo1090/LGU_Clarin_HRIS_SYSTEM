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

function addSheet(
    workbook: Workbook,
    name: string,
    widths: number[],
    frozenRows: number,
) {
    const sheet = workbook.addWorksheet(name, {
        views: [{ state: 'frozen', ySplit: frozenRows, showGridLines: false }],
        pageSetup: { fitToPage: true, fitToWidth: 1, fitToHeight: 0 },
        properties: { defaultRowHeight: 20 },
    });
    sheet.columns = widths.map((width) => ({
        width,
        style: {
            alignment: { vertical: 'middle', wrapText: true },
        },
    }));
    return sheet;
}

function stripeRows(sheet: Worksheet, firstRow: number) {
    for (let index = firstRow; index <= sheet.rowCount; index++) {
        if ((index - firstRow) % 2 !== 0) continue;
        sheet.getRow(index).eachCell((cell) => {
            cell.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: { argb: 'FFF0F6F2' },
            };
        });
    }
}

function addChart(
    workbook: Workbook,
    sheet: Worksheet,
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

    const legend = sheet.addRow(series.length > 1 ? series : ['Chart']);
    formatHeader(sheet, legend.number);
    if (series.length > 1) {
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
    sheet.pageSetup.printArea = `A1:${sheet.getColumn(sheet.columns.length).letter}${lastRow}`;
}

export async function downloadDashboardReport(
    cards: DashboardMetric[],
    analytics: DashboardAnalytics,
    statusLabel: (status: string) => string,
) {
    const { default: ExcelJS } = await import('exceljs');
    const workbook = new ExcelJS.Workbook();
    const overview = addSheet(workbook, 'Overview', [31, 35], 4);
    overview.addRows([
        ['LGU Clarin HRIS dashboard'],
        ['Scope', analytics.scope],
        ['Reporting period', analytics.period.label],
        ['Current metric', 'Value'],
        ...cards.map((card) => [card.label, card.value]),
    ]);
    overview.mergeCells('A1:B1');
    overview.getRow(1).height = 28;
    overview.getRow(2).height = 32;
    overview.getRow(3).height = 32;
    formatHeader(overview, 1);
    formatHeader(overview, 4);
    stripeRows(overview, 5);

    const addTrendSheet = (
        name: string,
        title: string,
        category: string,
        series: string[],
        rows: ReportRow[],
        currency = false,
    ) => {
        const sheet = addSheet(
            workbook,
            name,
            [34, 18, ...series.slice(1).map(() => 15)],
            2,
        );
        sheet.addRow([title]);
        sheet.mergeCells(1, 1, 1, sheet.columns.length);
        sheet.getRow(1).height = 28;
        sheet.addRow([category, ...series]).height = 34;
        for (const row of rows) {
            sheet.addRow(row).height = 28;
        }
        for (let index = 2; index <= sheet.columns.length; index++) {
            sheet.getColumn(index).numFmt = currency
                ? currencyFormat
                : countFormat;
        }
        formatHeader(sheet, 1);
        formatHeader(sheet, 2);
        stripeRows(sheet, 3);
        if (rows.length) {
            sheet.addRow([]);
            addChart(workbook, sheet, series, rows, currency);
        } else {
            sheet.addRow(['No records in this period.']);
        }
    };

    addTrendSheet(
        'Distribution',
        analytics.distribution.title,
        'Category',
        [analytics.distribution.unit],
        analytics.distribution.data.map(({ label, value }) => [label, value]),
    );
    addTrendSheet(
        'Trends',
        analytics.bars.title,
        'Month',
        analytics.bars.series.map(({ label }) => label),
        analytics.bars.data.map((item) => [
            item.period,
            ...analytics.bars.series.map(({ key }) => Number(item[key] ?? 0)),
        ]),
        analytics.bars.currency,
    );
    addTrendSheet(
        'Activity',
        analytics.activity.title,
        'Month',
        ['Count'],
        analytics.activity.data.map((item) => [
            item.period,
            Number(item.value ?? 0),
        ]),
    );

    const records = addSheet(workbook, 'Records', [20, 25, 29, 14, 20, 18], 3);
    records.addRows([
        [analytics.records.title],
        [analytics.records.description],
        [
            'Reference',
            'Name / record',
            'Type',
            'Date',
            'Status',
            analytics.records.valueLabel,
        ],
        ...analytics.records.data.map((row) => [
            row.reference,
            row.subject,
            row.description,
            row.date ?? '',
            statusLabel(row.status),
            row.value,
        ]),
    ]);
    records.mergeCells('A1:F1');
    records.mergeCells('A2:F2');
    records.getRow(1).height = 28;
    records.getRow(2).height = 32;
    records.getRow(3).height = 32;
    formatHeader(records, 1);
    formatHeader(records, 3);
    stripeRows(records, 4);
    records.autoFilter = `A3:F${records.rowCount}`;
    records.getColumn(6).numFmt = '#,##0.##';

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
