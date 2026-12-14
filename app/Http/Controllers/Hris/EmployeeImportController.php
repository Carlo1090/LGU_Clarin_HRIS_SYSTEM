<?php

namespace App\Http\Controllers\Hris;

use App\Http\Responses\EmployeePasswordSlips;
use App\Imports\EmployeeSpreadsheetImport;
use App\Models\Employee;
use App\Support\EmployeeImportTemplate;
use App\Support\HrisPasswordConfirmation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class EmployeeImportController
{
    public function downloadTemplate(Request $request, EmployeeImportTemplate $template): BinaryFileResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $path = storage_path('app/private/'.uniqid('employee-template-').'.xlsx');
        $template->download($path, $template->statuses());

        return response()->download($path, 'EMPLOYEE-BULK-IMPORT-TEMPLATE.xlsx')->deleteFileAfterSend();
    }

    public function create(Request $request, EmployeeImportTemplate $template): Response
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);

        $token = $request->query('token');
        $rows = is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)
            ? $request->session()->get('employee_import.'.$token)
            : null;

        $previewRows = [];
        $counts = ['all' => 0, 'ready' => 0, 'skipped' => 0, 'held' => 0];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    unset($row['data']);
                    $row['result'] = $row['account_action'] === 'Skip' ? 'skipped' : ($row['valid'] ? 'ready' : 'held');
                    $counts['all']++;
                    $counts[$row['result']]++;
                    $previewRows[] = $row;
                }
            }
        }

        return Inertia::render('hris/import-employees', [
            'statusOptions' => $template->statuses(),
            'columns' => $template->columns(),
            'rows' => $this->withAvatars($previewRows),
            'counts' => $counts,
            'token' => is_array($rows) ? $token : null,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function withAvatars(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $photos = Employee::query()->whereIn('employee_number', array_column($rows, 'employee_number'))
            ->select('employee_number')->addSelect(['avatar' => Employee::accountAvatarQuery()])->pluck('avatar', 'employee_number');

        return array_map(fn ($row) => $row + ['avatar' => $photos->get($row['employee_number'])], $rows);
    }

    public function updateTemplate(Request $request, EmployeeImportTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $input = $request->validate([
            'columns' => ['required', 'array', 'min:5', 'max:40'],
            'columns.*.key' => ['nullable', 'string', 'max:100'],
            'columns.*.label' => ['required', 'string', 'max:64'],
            'status_options' => ['required', 'array', 'min:1', 'max:8'],
            'status_options.*' => ['required', 'string', 'max:30', 'not_regex:/,/'],
        ]);
        $statuses = array_map(trim(...), array_values($input['status_options']));
        if (in_array('', $statuses, true) || count(array_unique($statuses)) !== count($statuses)) {
            throw ValidationException::withMessages(['status_options' => 'Enter distinct status names without blank values.']);
        }
        if (strlen(implode(',', $statuses)) > 253) {
            throw ValidationException::withMessages(['status_options' => 'The combined status choices are too long for Excel’s dropdown.']);
        }
        $template->save($input['columns'], $statuses);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Employee template columns and choices updated.']);

        return back();
    }

    public function preview(Request $request, EmployeeSpreadsheetImport $import): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $input = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);
        $rows = $import->parse($request->file('file'));
        $token = bin2hex(random_bytes(32));
        $request->session()->put('employee_import.'.$token, $rows);

        return redirect()->route('hris.employees.import', ['token' => $token]);
    }

    public function store(Request $request, EmployeeSpreadsheetImport $import): HttpResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        HrisPasswordConfirmation::require($request);
        $input = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);
        $rows = $request->session()->pull('employee_import.'.$input['token']);
        abort_unless(is_array($rows) && count($rows), 410, 'Import preview expired. Upload the workbook again.');
        $result = $import->commit(array_values($rows), $request->user());

        return EmployeePasswordSlips::respond($request, $result['credentials'], $result['rejected'], imported: true, skipped: $result['skipped']);
    }
}
