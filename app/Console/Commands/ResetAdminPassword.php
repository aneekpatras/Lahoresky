<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Sets a new password for an existing admin, interactively: the email is asked, then the new password (hidden, twice,
 * same rule as admin:create). The password never comes from arguments and is never printed. The admin's other
 * sessions and "remember me" logins are ended; two-factor authentication stays as it was.
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password';

    protected $description = 'Set a new password for an admin user (asks for email and password)';

    private const ATTEMPTS = 3;

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command is interactive only (it asks for the password).');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Admin email')));
        $user = $email === '' ? null : User::whereIn('role', array_keys(User::ROLES))->whereRaw('lower(email) = ?', [$email])->first();
        if (! $user) {
            $this->error('No admin user has that email.');

            return self::FAILURE;
        }

        for ($try = 1; $try <= self::ATTEMPTS; $try++) {
            $password = (string) $this->secret('New password (min. 12 characters, upper and lower case, a number and a symbol)');
            $check = Validator::make(['password' => $password],
                ['password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]);
            if ($check->fails()) {
                $this->error($check->errors()->first('password'));

                continue;
            }
            if ((string) $this->secret('Repeat the new password') !== $password) {
                $this->error('The passwords do not match.');

                continue;
            }

            $user->password = $password; // hashed by the model's cast
            $user->setRememberToken(Str::random(60));
            $user->save();
            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
            }

            $this->info('Password changed. Other sessions of this admin were logged out.');
            $this->line('Admin panel: '.url('/'.admin_path()));

            return self::SUCCESS;
        }

        $this->error('Password not changed (too many attempts).');

        return self::FAILURE;
    }
}
