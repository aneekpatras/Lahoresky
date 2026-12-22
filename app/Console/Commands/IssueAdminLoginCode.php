<?php

namespace App\Console\Commands;

use App\Auth\EmailCodeAuthentication;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Recovery when the two-factor email does not arrive: prints a one-time 6-digit code for the admin's login, to be typed
 * into the same code field. Valid 10 minutes, single use, stored only as a hash; it also lifts a wrong-code lockout.
 * Needs shell access to the server, so it is as strong as the server login. Interactive only.
 */
class IssueAdminLoginCode extends Command
{
    protected $signature = 'admin:login-code';

    protected $description = 'Print a one-time two-factor code for an admin whose code email does not arrive';

    public function handle(EmailCodeAuthentication $provider): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command is interactive only.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Admin email')));
        $user = $email === '' ? null : User::whereIn('role', array_keys(User::ROLES))->whereRaw('lower(email) = ?', [$email])->first();
        if (! $user) {
            $this->error('No admin user has that email.');

            return self::FAILURE;
        }
        if (in_array(config('cache.default'), ['array', 'null'], true)) {
            $this->error('The cache store is not shared with the website (CACHE_STORE), so a code from here cannot work.');

            return self::FAILURE;
        }

        $code = $provider->issueRecoveryCode($user);
        $this->line('One-time code: <info>'.$code.'</info>');
        $this->line('Log in with email and password, then type this code in the code field. Valid '
            .EmailCodeAuthentication::EXPIRY_MINUTES.' minutes, once. Do not share it.');

        return self::SUCCESS;
    }
}
