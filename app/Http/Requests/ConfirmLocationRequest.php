<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'submit_action' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:in_selected_area,moving,at_assembly_point,cannot_confirm,needs_help,evacuated_off_campus'],
            'location_code' => ['nullable', 'regex:/^1[1-4][1-5]$/'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'building_id' => ['nullable', 'integer', 'min:1'],
            'floor_id' => ['nullable', 'integer', 'min:1'],
            'needs_help' => ['nullable'],
            'help_details' => ['nullable', 'string', 'max:500'],
            'location_note' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'location_code.regex' => 'รหัสห้องไม่ถูกต้อง กรุณากรอกรหัส 3 หลักที่มีในแผนผัง (111–145)',
        ];
    }
}
