const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require(
    path.join(process.env.HRIS_SMOKE_TOOLS, 'node_modules', 'playwright-core'),
);

async function signIn(page, origin, account, destination = '/dashboard') {
    await page.goto(origin + '/login');
    const form = page.locator('form').filter({
        has: page.locator('input[name="password"]'),
    });
    await form.locator('input[name="email"]').fill(account.login);
    await form.locator('input[name="password"]').fill(account.password);
    await form.locator('button[type="submit"]').click();
    await page.waitForURL((url) => url.pathname === destination);
}

async function download(page, button) {
    const [file] = await Promise.all([
        page.waitForEvent('download'),
        button.click(),
    ]);

    return {
        name: file.suggestedFilename(),
        content: await fs.readFile(await file.path()),
    };
}

async function verifyProfileCancel(page, origin) {
    await page.goto(origin + '/hris/my-profile');
    const field = page.locator('fieldset').filter({
        has: page.locator('label[for="draft-gsis_bp_number"]'),
    });
    const edit = field.getByRole('button', {
        name: 'Request change',
        exact: true,
    });
    const input = field.locator('#draft-gsis_bp_number');
    await edit.click();
    await input.fill('SYNTHETIC-EDIT');
    const [saved] = await Promise.all([
        page.waitForResponse(
            (response) =>
                response.request().method() === 'PATCH' &&
                response.url().endsWith('/my-profile/draft'),
        ),
        input.press('Tab'),
    ]);
    assert.equal(saved.status(), 204);
    await field
        .getByRole('button', { name: 'Cancel change to GSIS BP Number' })
        .click();
    await edit.waitFor();
    await page.reload();
    await edit.click();
    assert.equal(await input.getAttribute('placeholder'), null);
    assert.equal(await input.inputValue(), '');
}

async function verifyBiometricLinks(page, origin, head) {
    await page.goto(
        origin + '/hris/attendance/logs?month=2026-12&unassigned=1',
    );
    const linkGroup = async (id) => {
        const group = page.getByRole('row').filter({
            has: page.locator('a').filter({ hasText: new RegExp(`^${id}$`) }),
        });
        await group.getByRole('button', { name: 'Link to employee' }).click();
        const dialog = page.getByRole('dialog');
        const candidate = dialog.getByRole('option', { name: /BIO-QA-03/ });
        await dialog
            .getByRole('combobox')
            .selectOption(await candidate.getAttribute('value'));
        return dialog;
    };

    let dialog = await linkGroup(9905);
    await dialog.getByRole('button', { name: 'Link', exact: true }).click();
    const importError = dialog.getByRole('alert');
    await importError.waitFor();
    assert.match(
        await importError.textContent(),
        /Biometric ID 9905 is already linked to Mendoza, Ana from Dec 20, 2026/,
    );
    assert.match(
        await importError.getAttribute('class'),
        /bg-red-950.*text-red-100/,
    );
    await dialog.getByRole('button', { name: 'Cancel', exact: true }).click();
    dialog = await linkGroup(9919);
    await dialog.getByLabel('Effective from').fill('2026-12-14T00:00');
    await dialog.getByRole('button', { name: 'Link', exact: true }).click();
    await dialog.waitFor({ state: 'hidden' });

    await page.goto(origin + '/hris/employees?q=BIO-QA');
    const row = page.getByRole('row').filter({ hasText: 'BIO-QA-01' });
    const locked = page.getByRole('row').filter({ hasText: 'BIO-QA-02' });
    const input = row.getByRole('textbox', {
        name: 'Biometric ID for BIO-QA-01',
    });
    const save = row.getByRole('button', { name: 'Save biometric ID' });
    await row.getByText('Linked since Dec 1, 2026', { exact: true }).waitFor();
    assert.equal(
        await locked
            .getByRole('textbox', { name: 'Biometric ID for BIO-QA-02' })
            .isDisabled(),
        true,
    );
    await locked.getByText('Locked', { exact: true }).waitFor();
    assert.equal(
        await locked
            .getByRole('button', { name: 'Unlock biometric ID' })
            .locator('svg.lucide-lock')
            .count(),
        1,
    );
    assert.equal(
        await row
            .getByRole('button', { name: 'Lock biometric ID' })
            .locator('svg.lucide-lock-open')
            .count(),
        1,
    );

    await input.fill('');
    await save.click();
    dialog = page.getByRole('dialog');
    await dialog
        .getByRole('heading', { name: 'Remove biometric ID' })
        .waitFor();
    assert.match(
        await dialog.getByLabel('Ends on').inputValue(),
        /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/,
    );
    assert.match(
        await dialog.textContent(),
        /Remove biometric ID 9920 from Reyes, Alex\?.*Past punches stay with this employee/,
    );
    await dialog.getByRole('button', { name: 'Cancel', exact: true }).click();
    assert.equal(await input.inputValue(), '9920');

    await input.fill('');
    await save.click();
    await dialog.getByLabel('Ends on').fill('2026-12-17T13:42');
    const remove = dialog.getByRole('button', { name: 'Remove ID' });
    await remove.click();
    const password = dialog.locator('input[type="password"]');
    await password.fill(head.password);
    await remove.click();
    await dialog.waitFor({ state: 'hidden' });
    assert.equal(await input.inputValue(), '');
    assert.equal(
        await row.getByText('Pending verification', { exact: true }).count(),
        0,
    );

    await input.fill('9905');
    await row.getByLabel('Effective from').fill('2026-12-17T13:42');
    await save.click();
    const directoryError = row.getByRole('alert');
    await directoryError.waitFor();
    assert.match(
        await directoryError.textContent(),
        /Biometric ID 9905 is already linked to Mendoza, Ana/,
    );
    assert.equal(await input.inputValue(), '9905');
    assert.equal(await input.getAttribute('aria-invalid'), 'true');
    assert.equal(await save.isEnabled(), true);
    await row.getByRole('button', { name: 'View history' }).click();
    await dialog.getByRole('row').filter({ hasText: 'Mendoza, Ana' }).waitFor();
    await page.keyboard.press('Escape');

    await input.fill('9921');
    await directoryError.waitFor({ state: 'hidden' });
    assert.equal(await input.getAttribute('aria-invalid'), 'false');
    assert.equal(
        (await row.getByLabel('Effective from').inputValue()).slice(0, 16),
        '2026-12-17T13:42',
    );
    await save.click();
    await row.getByText('Pending verification', { exact: true }).waitFor();
    await row.getByRole('button', { name: 'Actions', exact: true }).click();
    await row.getByRole('button', { name: 'Biometric ID history' }).click();
    const entries = dialog.getByRole('row').filter({ hasText: 'Reyes, Alex' });
    await entries.nth(1).waitFor();
    assert.match(await entries.nth(0).textContent(), /^9920.*Dec 17, 2026/);
    assert.match(await entries.nth(1).textContent(), /^9921.*now/);
}

async function verifyPasswordSlip(page, credentials) {
    const row = page.getByRole('row').filter({ hasText: 'AUDIT-EMPLOYEE' });
    await row.getByRole('button', { name: 'Actions', exact: true }).click();
    assert.equal(await row.getByRole('button', { name: /delete/i }).count(), 0);
    const issue = 'Issue temporary password';
    await row.getByRole('button', { name: issue, exact: true }).click();
    const dialog = page.getByRole('dialog');
    await dialog
        .locator('input[type="password"]')
        .fill(credentials.head.password);
    await dialog
        .locator('input:not([type="password"])')
        .fill('Synthetic smoke check');

    const [response] = await Promise.all([
        page.waitForResponse(
            (reply) =>
                reply.request().method() === 'POST' &&
                reply.url().endsWith('/reset-password'),
        ),
        dialog.getByRole('button', { name: issue }).click(),
    ]);
    assert.equal(response.status(), 200);
    assert.match(response.headers()['cache-control'], /no-store/);
    const password = (await response.json()).flash.temporaryPasswordSlips[0]
        .temporary_password;
    assert.equal(typeof password, 'string');
    await page
        .getByRole('heading', { name: 'Temporary password issued' })
        .waitFor();
    const sheet = page.locator('[data-password-slip-sheet]');
    assert.equal((await sheet.textContent()).includes(password), false);
    await sheet.getByRole('button', { name: 'Show', exact: true }).click();
    const hide = sheet.getByRole('button', { name: 'Hide', exact: true });
    await hide.waitFor();
    assert.equal((await sheet.textContent()).includes(password), true);
    await hide.click();

    await page.evaluate((expectedPassword) => {
        const print = window.print;
        window.print = () => {
            window.print = print;
            document.body.dataset.smokePrinted = String(
                document
                    .querySelector('[data-password-slip-sheet]')
                    .textContent.includes(expectedPassword),
            );
        };
    }, password);
    await page.getByRole('button', { name: 'Print password slips' }).click();
    await page.getByRole('heading', { name: 'Did the slips print?' }).waitFor();
    assert.equal(
        await page.locator('body').getAttribute('data-smoke-printed'),
        'true',
    );
    assert.equal((await sheet.textContent()).includes(password), false);
    await page.evaluate(() => {
        delete document.body.dataset.smokePrinted;
    });

    return password;
}

async function main() {
    const origin = process.env.APP_URL;
    const credentials = JSON.parse(
        await fs.readFile(process.env.HRIS_SMOKE_CREDENTIALS, 'utf8'),
    );
    const browser = await chromium.launch({
        executablePath: process.env.HRIS_SMOKE_BROWSER,
    });

    try {
        const admin = await browser.newContext();
        await admin.route(
            (url) => url.origin !== origin,
            (route) => route.abort(),
        );
        const page = await admin.newPage();
        await signIn(page, origin, credentials.head);

        const report = await download(
            page,
            page.getByRole('button', { name: 'Export report' }),
        );
        assert.match(report.name, /\.xlsx$/);
        assert.equal(report.content.subarray(0, 2).toString(), 'PK');

        await page.goto(origin + '/hris/attendance/logs?month=2026-12');
        const upload = page.locator('form').filter({
            has: page.locator('input[type="file"]'),
        });
        await upload
            .getByRole('button', { name: 'Import', exact: true })
            .click();
        await page.getByText('Choose a file first.', { exact: true }).waitFor();
        await upload.locator('input[type="file"]').setInputFiles({
            name: 'smoke-punches.dat',
            mimeType: 'text/plain',
            buffer: Buffer.from(
                [9901, 9905, 9919]
                    .map((id) => `${id}\t2026-12-14 08:00:00\t1\t0\t1\t0\n`)
                    .join(''),
            ),
        });
        await upload
            .getByRole('button', { name: 'Import', exact: true })
            .click();
        await page
            .getByText('smoke-punches.dat', { exact: true })
            .first()
            .waitFor();
        await page.goto(
            origin +
                '/hris/attendance/daily-punches?start_date=2026-12-14&end_date=2026-12-14',
        );
        const punches = await download(
            page,
            page.getByRole('link', { name: 'Export Excel XML' }),
        );
        assert.match(punches.name, /\.xml$/);
        assert.match(punches.content.toString(), /ss:Name="Daily Punches"/);
        assert.match(punches.content.toString(), /ss:Name="Raw Punches"/);

        await verifyBiometricLinks(page, origin, credentials.head);
        await page.goto(origin + '/hris/employees');
        await page
            .getByRole('searchbox', {
                name: 'Search by name or employee number',
            })
            .fill('AUDIT-EMPLOYEE');
        await page.getByRole('button', { name: 'Search', exact: true }).click();
        await page.waitForURL(
            (url) => url.searchParams.get('q') === 'AUDIT-EMPLOYEE',
        );
        assert.equal(
            await page
                .getByRole('row')
                .filter({ hasText: 'AUDIT-HEAD' })
                .count(),
            0,
        );
        const employeeContext = await browser.newContext();
        await employeeContext.route(
            (url) => url.origin !== origin,
            (route) => route.abort(),
        );
        const employee = await employeeContext.newPage();
        await signIn(employee, origin, credentials.employee);
        await verifyProfileCancel(employee, origin);
        await employeeContext.close();

        const password = await verifyPasswordSlip(page, credentials);
        const temporaryContext = await browser.newContext();
        await temporaryContext.route(
            (url) => url.origin !== origin,
            (route) => route.abort(),
        );
        await signIn(
            await temporaryContext.newPage(),
            origin,
            { ...credentials.employee, password },
            '/change-password',
        );
        console.log(
            'Browser smoke passed for dashboard, attendance, biometric links, directory, profile cancellation, and temporary passwords.',
        );
    } finally {
        await browser.close();
    }
}

main().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
