import type { ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vite-plus/test';
import LeaveFormPreviewDialog from '../../resources/js/components/leave-form-preview-dialog';

vi.mock('@/components/ui/dialog', () => {
    const Container = ({ children }: { children: ReactNode }) => children;
    return {
        Dialog: Container,
        DialogContent: Container,
        DialogTitle: Container,
        DialogTrigger: Container,
    };
});

it.each([
    ['Within the Philippines', 'Cebu City'],
    ['Abroad', 'Tokyo'],
    ['Out Patient', 'Follow-up consultation'],
])(
    'prints the supplied detail for %s inside its parentheses',
    (reason, reasonDetails) => {
        const html = renderToStaticMarkup(
            <LeaveFormPreviewDialog
                draft={{
                    applicant: {
                        firstName: 'Test',
                        middleName: null,
                        lastName: 'Employee',
                        department: null,
                        position: null,
                    },
                    filingDate: '2026-12-17',
                    leaveType: 'Vacation Leave',
                    inclusiveDates: '2026-12-18',
                    daysRequested: '1 day',
                    reason,
                    reasonDetails,
                    commutation: false,
                }}
            />,
        );
        const printText = html.replace(/<[^>]*>/g, '');
        expect(printText).toContain(`${reason} (${reasonDetails})`);
        expect(printText).toContain('In Hospital (Specify illness)');
    },
);
