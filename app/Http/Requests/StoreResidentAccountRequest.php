<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\PhilippineMobile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreResidentAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'mobile' => ['required', 'regex:/^\+639\d{9}$/'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')],
            'barangay_id' => ['required', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality_id'))],
            'address' => ['required', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $mobile = app(PhilippineMobile::class)->normalize((string) $this->input('mobile'));

        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'mobile' => $mobile ?? $this->input('mobile'),
        ]);
    }
}
