<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CenterOperatingStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCenterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        abort_unless($this->route('center')?->barangay_id === $this->user()?->barangay_id, 404);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operating_status' => ['required', Rule::enum(CenterOperatingStatus::class)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'access_note' => ['nullable', 'string', 'max:2000'],
            'services' => ['array'],
            'services.*' => ['integer', 'distinct', Rule::exists('center_services', 'id')],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
