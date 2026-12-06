<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('secretsanta:organizer', function () {
    $email = Str::lower(trim((string) $this->ask('Organizer email')));
    $emailValidator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
    if ($emailValidator->fails()) {
        $this->error($emailValidator->errors()->first());

        return 1;
    }

    $user = User::query()->where('email', $email)->first();

    if ($user) {
        if (! $this->confirm('Grant organizer access to this existing account?')) {
            return 1;
        }

        $user->forceFill(['is_organizer' => true])->save();
        $this->info('Organizer access granted.');

        return 0;
    }

    $data = [
        'name' => trim((string) $this->ask('Organizer name')),
        'password' => $this->secret('Password'),
        'password_confirmation' => $this->secret('Confirm password'),
    ];
    $validator = Validator::make($data, [
        'name' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', Password::default(), 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = new User(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
    $user->forceFill(['is_organizer' => true, 'email_verified_at' => now()])->save();
    $this->info('Organizer account created. Sign in with this email and password.');

    return 0;
})->purpose('Create an organizer account or grant organizer access');
