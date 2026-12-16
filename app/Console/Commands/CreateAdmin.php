<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates an admin user interactively. Nothing is taken from code or arguments: name, email and password are asked
 * for (the password hidden and twice). The new admin must set up two-factor authentication at the first login.
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create an admin user for the admin panel (asks for name, email and password)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command is interactive only (it asks for the password).');

            return self::FAILURE;
        }

        $name = $this->askValid('Name', ['required', 'string', 'max:255']);
        $email = strtolower($this->askValid('Email', ['required', 'email', 'max:255', 'unique:users,email']));

        while (true) {
            $password = (string) $this->secret('Password (min. 12 characters, upper and lower case, a number and a symbol)');
            $check = Validator::make(['password' => $password],
                ['password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]);
            if ($check->fails()) {
                $this->error($check->errors()->first('password'));

                continue;
            }
            if ((string) $this->secret('Repeat the password') !== $password) {
                $this->error('The passwords do not match.');

                continue;
            }
            break;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = User::ROLE_ADMIN;
        $user->email_verified_at = now();
        $user->save();

        $this->info('Admin user created.');
        $this->line('Admin panel: '.url('/'.admin_path()));
        $this->line('At the first login you must set up two-factor authentication with an authenticator app.');

        return self::SUCCESS;
    }

    private function askValid(string $question, array $rules): string
    {
        while (true) {
            $value = trim((string) $this->ask($question));
            $check = Validator::make(['value' => $value], ['value' => $rules]);
            if (! $check->fails()) {
                return $value;
            }
            $this->error($check->errors()->first('value'));
        }
    }
}
