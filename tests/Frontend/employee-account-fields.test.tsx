import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it } from 'vite-plus/test';
import EmployeeAccountFields from '../../resources/js/components/employee-account-fields';

it('renders empty employee account fields with their intended autofill attributes', () => {
    const field = { value: '', onChange: () => {} };
    const html = renderToStaticMarkup(
        <EmployeeAccountFields
            copy={{
                employee_email: 'Email',
                employee_biometric_id: 'Biometric ID',
                employee_confirm_password: 'Confirm with your password',
                employee_optional: 'optional',
            }}
            email={field}
            biometric={field}
            confirmation={field}
        />,
    );

    for (const [name, autocomplete] of [
        ['account_email', 'off'],
        ['biometric_id', 'off'],
        ['password', 'new-password'],
    ]) {
        const input = html
            .match(/<input\b[^>]*>/g)
            ?.find((element) => element.includes(`name="${name}"`));
        expect(input).toContain(`autoComplete="${autocomplete}"`);
        expect(input).toContain('value=""');
    }
});
