<?php

namespace App\Console\Commands;

use App\Models\User;
use App\UserRole;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('asset-user:create {name} {email} {role=staff}')]
#[Description('Create an Efcharisto Nexus user account')]
class CreateAssetUser extends Command
{
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->error('Role must be admin or staff.');

            return self::FAILURE;
        }

        $input = [
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
        ];
        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 12 characters)');
        $passwordConfirmation = $this->secret('Confirm password');

        if (strlen((string) $password) < 12 || $password !== $passwordConfirmation) {
            $this->error('Passwords must match and be at least 12 characters long.');

            return self::FAILURE;
        }

        User::create([
            ...$input,
            'password' => $password,
            'role' => $role,
        ]);

        $this->info("Created {$role->value} user {$input['email']}.");

        return self::SUCCESS;
    }
}
