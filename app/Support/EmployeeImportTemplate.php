<?php

namespace App\Support;

use App\Models\Department;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class EmployeeImportTemplate
{
    private const REQUIRED = ['employee_number', 'first_name', 'last_name', 'department', 'employment_status'];

    private const DEFAULT_COLUMNS = [
        ['key' => 'employee_number', 'label' => 'Employee Number'], ['key' => 'first_name', 'label' => 'First Name'],
        ['key' => 'middle_name', 'label' => 'Middle Name'], ['key' => 'last_name', 'label' => 'Last Name'],
        ['key' => 'suffix', 'label' => 'Suffix'], ['key' => 'gender', 'label' => 'Gender'],
        ['key' => 'department', 'label' => 'Department'],
        ['key' => 'position', 'label' => 'Position'], ['key' => 'employment_status', 'label' => 'Employment Status'],
        ['key' => 'date_hired', 'label' => 'Date Hired'], ['key' => 'email', 'label' => 'Email Address'],
        ['key' => 'biometric_id', 'label' => 'Bio ID'],
    ];

    private function path(): string
    {
        return storage_path('app/private/employee-import-columns.json');
    }

    /** @return list<array{key: string, label: string}> */
    public function columns(): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return self::DEFAULT_COLUMNS;
        }
        $saved = json_decode((string) file_get_contents($path), true);

        if (! is_array($saved['columns'] ?? null)) {
            return self::DEFAULT_COLUMNS;
        }

        $allowed = array_column(self::DEFAULT_COLUMNS, 'key');
        $columns = [];
        foreach ($saved['columns'] as $column) {
            if (is_array($column) && is_string($column['key'] ?? null) && is_string($column['label'] ?? null)
                && (in_array($column['key'], $allowed, true) || str_starts_with($column['key'], 'custom_'))) {
                $columns[] = ['key' => $column['key'], 'label' => $column['label']];
            }
        }
        $byKey = array_column($columns, null, 'key');
        foreach (self::DEFAULT_COLUMNS as $default) {
            if (in_array($default['key'], self::REQUIRED, true) && ! isset($byKey[$default['key']])) {
                $byKey[$default['key']] = $default;
            }
        }
        $ordered = [];
        foreach (self::DEFAULT_COLUMNS as $column) {
            if (isset($byKey[$column['key']])) {
                $ordered[] = $byKey[$column['key']];
            }
        }
        $custom = array_values(array_filter($columns, fn (array $column) => str_starts_with($column['key'], 'custom_')));

        return [...$ordered, ...$custom];
    }

    /** @return list<string> */
    public function statuses(): array
    {
        $saved = is_file($this->path()) ? json_decode((string) file_get_contents($this->path()), true) : null;

        return $saved['status_options'] ?? ['active', 'on leave', 'inactive', 'terminated'];
    }

    /**
     * @param  array<array{key?: string|null, label: string}>  $columns
     * @param  list<string>  $statuses
     */
    public function save(array $columns, array $statuses): void
    {
        $known = array_column(self::DEFAULT_COLUMNS, 'key');
        $oldCustom = array_filter(array_column($this->columns(), 'key'), fn ($key) => str_starts_with($key, 'custom_'));
        $normalized = [];
        foreach ($columns as $column) {
            $key = $column['key'] ?? '';
            if ($key === '') {
                $key = 'custom_'.(Str::slug($column['label']) ?: 'field').'_'.Str::lower(Str::random(5));
            } elseif (! in_array($key, $known, true) && ! in_array($key, $oldCustom, true)) {
                throw ValidationException::withMessages(['columns' => 'Column key is not supported.']);
            }
            $normalized[] = ['key' => $key, 'label' => trim($column['label'])];
        }
        $columns = $normalized;
        $keys = array_column($columns, 'key');
        $labels = array_map(fn ($label) => mb_strtolower(trim($label)), array_column($columns, 'label'));
        if (in_array('', $labels, true) || array_diff(self::REQUIRED, $keys) || count($keys) !== count(array_unique($keys)) || count($labels) !== count(array_unique($labels))) {
            throw ValidationException::withMessages(['columns' => 'Keep all required columns and use unique column names.']);
        }
        $removed = array_diff(array_column($this->columns(), 'key'), $keys);
        if (array_intersect(self::REQUIRED, $removed)) {
            throw ValidationException::withMessages(['columns' => 'Required employee columns cannot be removed.']);
        }
        $path = $this->path();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['columns' => $columns, 'status_options' => $statuses], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
    }

    /** @param list<string> $statuses */
    public function download(string $path, array $statuses): void
    {
        $columns = $this->columns();
        $departments = Department::query()->orderBy('name')->pluck('name')->unique()->values();
        $departmentRows = '<row r="1"><c r="A1" s="1" t="inlineStr"><is><t>Department</t></is></c></row>';
        foreach ($departments as $index => $name) {
            $row = $index + 2;
            $escaped = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $departmentRows .= '<row r="'.$row.'"><c r="A'.$row.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c></row>';
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create the employee workbook.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $departmentRange = $departments->isEmpty() ? '' : '<definedNames><definedName name="DepartmentOptions">Departments!$A$2:$A$'.($departments->count() + 1).'</definedName></definedNames>';
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="EMPLOYEES" sheetId="1" r:id="rId1"/><sheet name="Departments" sheetId="2" r:id="rId3"/></sheets>'.$departmentRange.'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet2.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="60" customWidth="1"/></cols><sheetData>'.$departmentRows.'</sheetData></worksheet>');

        $widths = [
            'suffix' => 14, 'gender' => 16, 'department' => 42,
            'position' => 30, 'date_hired' => 18, 'email' => 34,
        ];
        $cols = $header = '';
        foreach ($columns as $index => $column) {
            $number = $index + 1;
            $letter = $this->columnName($number);
            $width = max($widths[$column['key']] ?? 22, min(42, mb_strlen($column['label']) + 2));
            $textStyle = in_array($column['key'], ['employee_number', 'biometric_id'], true) ? ' style="3"' : '';
            $headerStyle = in_array($column['key'], self::REQUIRED, true) ? 1 : 2;
            $cols .= '<col min="'.$number.'" max="'.$number.'" width="'.$width.'" customWidth="1"'.$textStyle.'/>';
            $header .= '<c r="'.$letter.'1" s="'.$headerStyle.'" t="inlineStr"><is><t>'.htmlspecialchars($column['label'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
        }
        $last = $this->columnName(count($columns));
        $validations = '';
        foreach ($columns as $index => $column) {
            $letter = $this->columnName($index + 1);
            if ($column['key'] === 'employment_status') {
                $validations .= '<dataValidation type="list" allowBlank="1" sqref="'.$letter.'2:'.$letter.'5001"><formula1>"'.htmlspecialchars(implode(',', $statuses), ENT_XML1 | ENT_QUOTES, 'UTF-8').'"</formula1></dataValidation>';
            }
            if ($column['key'] === 'department' && $departments->isNotEmpty()) {
                $validations .= '<dataValidation type="list" showErrorMessage="1" sqref="'.$letter.'2:'.$letter.'5001"><formula1>DepartmentOptions</formula1></dataValidation>';
            }
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:'.$last.'5001"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'.$cols.'</cols><sheetData><row r="1" ht="38" customHeight="1">'.$header.'</row></sheetData><dataValidations count="'.substr_count($validations, '<dataValidation ').'">'.$validations.'</dataValidations></worksheet>');
        $zip->addFromString('xl/styles.xml', <<<'XML'
            <?xml version="1.0"?>
            <styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                <fonts count="3">
                    <font><sz val="11"/><name val="Calibri"/></font>
                    <font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
                    <font><b/><color rgb="FF183028"/><sz val="11"/><name val="Calibri"/></font>
                </fonts>
                <fills count="4">
                    <fill><patternFill patternType="none"/></fill>
                    <fill><patternFill patternType="gray125"/></fill>
                    <fill><patternFill patternType="solid"><fgColor rgb="FF174934"/><bgColor indexed="64"/></patternFill></fill>
                    <fill><patternFill patternType="solid"><fgColor rgb="FFDCEBE2"/><bgColor indexed="64"/></patternFill></fill>
                </fills>
                <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
                <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
                <cellXfs count="4">
                    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
                    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
                    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
                    <xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>
                </cellXfs>
                <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
            </styleSheet>
            XML);
        $zip->close();
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + $number % 26).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }
}
