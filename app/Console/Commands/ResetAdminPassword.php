<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gives the main administrator the first password again (ADMIN_PASSWORD in
 * .env, else a new random one) and lets the account sign in: for a computer
 * whose database came from an earlier copy with a forgotten password
 * (Windows: PAROL-TIKLASH.bat). Only someone at the computer can run it.
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password
        {email? : The account; by default ADMIN_EMAIL from .env, else the first administrator of the main company}';

    protected $description = 'Give the main administrator the first password again';

    public function handle(): int
    {
        // Read in its window by the person at the computer: in Latin letters, as the sign-in page.
        app()->setLocale('uz');
        $email = mb_strtolower(trim((string) ($this->argument('email') ?? '')));
        $user = $email !== ''
            ? User::where('email', $email)->first()
            : (User::where('email', config('fairvalue.admin.email'))->first()
                ?? User::whereNull('organization_id')->where('role', UserRole::Admin)->orderBy('id')->first());

        if ($email !== '' && ! $user) {
            $this->error(__('No account has the e-mail :email.', ['email' => $email]));

            return self::FAILURE;
        }

        $password = (string) config('fairvalue.admin.password') ?: Str::password(12, symbols: false);
        // With no administrator at all, the first one is made as by the seeder.
        $user ??= new User(['name' => 'Administrator', 'email' => config('fairvalue.admin.email'), 'role' => UserRole::Admin, 'position' => 'Direktor']);
        $user->forceFill(['password' => $password, 'is_active' => true, 'access_until' => null])->save();

        $this->info(__('Sign in with: :email / :password', ['email' => $user->email, 'password' => $password]));
        $this->line(__('Then change the password: your name at the top right → My profile.'));

        return self::SUCCESS;
    }
}
