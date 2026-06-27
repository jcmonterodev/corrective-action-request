<?php

namespace App\Concerns;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    protected function profileRules(?int $userId = null): array
    {
        return [
            'lastname'       => $this->nameRules(),
            'firstname'      => $this->nameRules(),
            'middlename'     => ['nullable', 'string', 'max:255'],
            'extension'      => ['nullable', 'string', 'max:50'],
            'email'          => $this->emailRules($userId),
            'personal_email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
