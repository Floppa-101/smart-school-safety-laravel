<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpsertRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['super_admin', 'admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'floor_id' => ['required', 'integer', 'min:1'],
            'room_code' => ['required', 'regex:/^1[1-4][1-5]$/'],
            'room_name' => ['required', 'string', 'max:255'],
            'room_type' => ['nullable', 'in:classroom,lab,office,corridor,staircase,exit,assembly_point'],
            'is_exit' => ['nullable'],
            'is_assembly' => ['nullable'],
        ];
    }
}
