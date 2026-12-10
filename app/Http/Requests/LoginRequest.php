<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** E-mail + password only (D-PX-967); the e-mail is compared without case and outer spaces. */
final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => __('app.auth.email_required'),
            'email.string' => __('app.auth.email_invalid'),
            'email.email' => __('app.auth.email_invalid'),
            'email.max' => __('app.auth.email_invalid'),
            'password.required' => __('app.auth.password_required'),
            'password.string' => __('app.auth.password_required'),
            'password.max' => __('app.auth.password_too_long'),
        ];
    }

    /** Five wrong tries a minute for one e-mail from one address. */
    public function throttleKey(): string
    {
        return 'login|'.mb_strtolower((string) $this->input('email')).'|'.$this->ip();
    }
}
