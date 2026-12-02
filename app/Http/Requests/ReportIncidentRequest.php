<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'incident_type' => ['nullable', 'in:fire,threat,general_emergency,earthquake,chemical'],
            'severity' => ['nullable', 'in:alert,urgent,emergency'],
            'location_code' => ['nullable', 'regex:/^1[1-4][1-5]$/'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'building_id' => ['nullable', 'integer', 'min:1'],
            'floor_id' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'location_code.regex' => 'รหัสห้องไม่ถูกต้อง กรุณากรอกรหัส 3 หลักที่มีในแผนผัง (111–145)',
            'description.required' => 'กรุณาระบุรายละเอียดเหตุการณ์',
        ];
    }
}
