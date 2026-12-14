<?php

namespace App\Http\Requests;

use App\Leave\LeaveWorkflow;
use App\Models\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SubmitLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $role = $this->routeIs('hris.leave-applications.on-behalf') ? 'HRMO Head' : 'Employee';

        return $user !== null && $user->is_active && $user->role?->name === $role;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $onBehalf = $this->routeIs('hris.leave-applications.on-behalf');
        $creditOnly = in_array($this->input('reason'), LeaveWorkflow::CREDIT_ONLY, true);

        return [
            'employee_id' => $onBehalf ? ['required', 'integer', 'exists:employees,id'] : ['exclude'],
            'filing_date' => $onBehalf ? ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Manila')->toDateString()] : ['exclude'],
            'leave_type_id' => ['required', 'integer', Rule::exists('leave_types', 'id')->where('is_active', true)],
            'dates' => [$creditOnly ? 'exclude' : 'required', 'array', 'list', 'min:1', 'max:366'],
            'dates.*' => ['array:date,portion'],
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
            'credits_requested' => [$creditOnly ? 'required' : 'exclude', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000'],
            'reason' => ['required', 'string', 'max:100'],
            'reason_details' => ['nullable', 'string', 'max:1900'],
            'commutation' => ['sometimes', 'boolean'],
            'allow_unpaid' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['dates.required' => 'Add at least one leave date before submitting.'];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $type = strtolower(LeaveType::query()->findOrFail($this->integer('leave_type_id'))->name);
            $options = match ($type) {
                'vacation leave', 'mandatory/forced leave', 'special privilege leave' => ['Within the Philippines', 'Abroad'],
                'sick leave' => ['In Hospital', 'Out Patient'],
                'special leave benefits for women' => ['Specify Illness'],
                'study leave' => ['Completion of Master’s Degree', 'BAR/Board Examination Review'],
                default => [],
            };
            $reason = $this->string('reason')->toString();
            if (! in_array($reason, [...$options, ...LeaveWorkflow::CREDIT_ONLY, 'Other reason'], true)) {
                $validator->errors()->add('reason', 'Choose a detail applicable to the selected leave type.');
            }
            if (in_array($reason, ['Abroad', 'In Hospital', 'Out Patient', 'Specify Illness', 'Other reason'], true) && blank($this->input('reason_details'))) {
                $validator->errors()->add('reason_details', 'Enter the requested details.');
            }
        }];
    }
}
