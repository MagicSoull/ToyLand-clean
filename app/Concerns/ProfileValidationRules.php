<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    protected function profileRules(?int $userId = null): array
    {
        $email = Rule::unique(User::class, 'email');
        $login = Rule::unique(User::class, 'login');
        if ($userId !== null) {
            $email->ignore($userId);
            $login->ignore($userId);
        }

        return [
            'lastname' => ['required', 'string', 'max:100'],
            'firstname' => ['required', 'string', 'max:100'],
            'middlename' => ['nullable', 'string', 'max:100'],
            'tel' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
            'email' => ['required', 'email', 'max:255', $email],
            'login' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/', $login],
        ];
    }
}
