<?php

namespace App\Http\Requests;

use App\Models\Contact;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contact = $this->route('contact');

        if ($contact instanceof Contact) {
            return $this->user()?->can('update', $contact) ?? false;
        }

        return $this->user()?->can('create', Contact::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::toE164($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'kind' => ['required', Rule::in(array_keys(Contact::KINDS))],
            'status' => ['required', Rule::in(array_keys(Contact::STATUSES))],
            'source' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'El teléfono debe estar en formato E.164 (ej. +5215512345678).',
        ];
    }
}
