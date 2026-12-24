<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function create(array $input): User
    {
        foreach (['email', 'login'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = Str::lower(trim($input[$field]));
            }
        }

        $validated = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create(Arr::only($validated, ['lastname', 'firstname', 'middlename', 'tel', 'email', 'login', 'password']));
    }
}
