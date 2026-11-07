<?php

namespace App\Http\Requests;

use App\Models\AdminInvitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminInvitationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', AdminInvitation::class) ?? false;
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
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email'), function (string $attribute, mixed $value, \Closure $fail): void {
                $domain = strtolower((string) substr(strrchr((string) $value, '@') ?: '', 1));
                $allowed = array_map(fn (string $item): string => strtolower(trim($item)), config('ligtas.admin_email_domains'));
                if (! in_array($domain, $allowed, true)) {
                    $fail('Use an approved official email address.');
                }
            }],
            'role' => ['required', Rule::in(['barangay_admin', 'municipal_admin'])],
            'barangay_id' => [Rule::requiredIf($this->input('role') === 'barangay_admin'), 'nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->user()?->municipality_id)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }
}
