<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('inventory:user {email} {--role=viewer}', function () {
    $data = [
        'email' => strtolower(trim($this->argument('email'))),
        'role' => $this->option('role'),
    ];
    $validator = Validator::make($data, [
        'email' => ['required', 'email', 'max:255', Rule::unique('users')],
        'role' => ['required', Rule::in(['admin', 'viewer'])],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    $name = trim((string) $this->ask('Display name'));
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(['name' => $name, 'password' => $password, 'password_confirmation' => $confirmation], [
        'name' => 'required|string|max:255',
        'password' => 'required|string|min:12|max:72|confirmed',
    ]);
    if ($validator->fails() || strlen((string) $password) > 72) {
        $this->error($validator->errors()->first() ?: 'The password must fit within 72 bytes.');

        return 1;
    }

    $user = new User(['name' => $name, 'email' => $data['email'], 'password' => $password]);
    $user->role = $data['role'];
    $user->save();
    $this->info(ucfirst($user->role).' account created.');

    return 0;
})->purpose('Create an inventory admin or viewer');

