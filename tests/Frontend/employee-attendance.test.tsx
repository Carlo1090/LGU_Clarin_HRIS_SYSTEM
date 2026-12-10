import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vite-plus/test';
import { AttendanceStatus } from '../../resources/js/components/employee-attendance-day';
import {
    adjacentMonth,
    attendanceHref,
    calendarDayStatus,
    formatDuration,
    parseAttendanceUrl,
    type AttendanceCopy,
} from '../../resources/js/lib/employee-attendance';

describe('My attendance', () => {
    it('renders a text badge for each correction state and review status', () => {
        const copy = {
            complete: 'Complete',
            needsReview: 'Needs review',
            correctionPending: 'Correction pending',
            correctionApproved: 'Correction approved',
            correctionRejected: 'Correction rejected',
            correctionReturned: 'Correction returned',
        } as AttendanceCopy;
        const cases = {
            complete: copy.complete,
            needs_review: copy.needsReview,
            correction_pending: copy.correctionPending,
            correction_approved: copy.correctionApproved,
            correction_rejected: copy.correctionRejected,
            correction_returned: copy.correctionReturned,
        } as const;

        for (const [status, label] of Object.entries(cases)) {
            expect(
                renderToStaticMarkup(
                    createElement(AttendanceStatus, {
                        status: status as keyof typeof cases,
                        copy,
                    }),
                ),
            ).toContain(`>${label}</span>`);
        }
    });

    it('formats whole minutes and unknown totals', () => {
        const copy = {
            duration: '{hours} h {minutes} m',
            unavailable: '\u2014',
        };
        expect(formatDuration(611, copy)).toBe('10 h 11 m');
        expect(formatDuration(2450, copy)).toBe('40 h 50 m');
        expect(formatDuration(0, copy)).toBe('0 h 0 m');
        expect(formatDuration(null, copy)).toBe(copy.unavailable);
    });

    it('preserves view and status on month navigation across year boundaries', () => {
        const path = '/hris/portal/my-attendance';
        const today = '2026-11-30';
        expect(parseAttendanceUrl(path, today)).toEqual({
            month: '2026-11',
            status: 'all',
            view: 'list',
        });
        const selection = parseAttendanceUrl(
            `${path}?month=2026-12&view=calendar&status=needs_review`,
            today,
        );
        const next = attendanceHref(path, {
            ...selection,
            month: adjacentMonth(selection.month, 1),
        });

        expect(next).toBe(
            `${path}?month=2027-01&view=calendar&status=needs_review`,
        );
        expect(parseAttendanceUrl(next, today)).toEqual({
            ...selection,
            month: '2027-01',
        });
        expect(adjacentMonth('2027-01', -1)).toBe(selection.month);
    });

    it('shows awaiting import only beyond a known cutoff and honors holidays', () => {
        const meta = {
            last_import_date: '2026-11-20',
            holidays: { '2026-11-30': 'Demo holiday' },
            punctuality: false,
        };
        expect(calendarDayStatus('2026-11-20', undefined, meta)).toBe(
            'no_record',
        );
        expect(calendarDayStatus('2026-11-21', undefined, meta)).toBe(
            'awaiting_import',
        );
        expect(calendarDayStatus('2026-11-30', undefined, meta)).toBe(
            'holiday',
        );
        expect(
            calendarDayStatus('2026-11-21', undefined, {
                ...meta,
                last_import_date: null,
            }),
        ).toBe('no_record');
    });
});
