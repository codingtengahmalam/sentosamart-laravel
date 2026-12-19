<?php

namespace App\Services\Actions;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * An Admin sets another user's password, for example when they can't receive the invite email.
 * Whatever the old password let in stops working: the user's sessions end, their "remember me"
 * cookie no longer signs them in, and an unused invite link can no longer overwrite the new
 * password. An Admin changes their own password under Settings, where the current one is asked.
 */
class SetUserPassword
{
    use PasswordValidationRules;

    public function handle(User $admin, User $user, string $password, string $passwordConfirmation): User
    {
        Gate::forUser($admin)->authorize('setPassword', $user);

        Validator::make(
            ['password' => $password, 'password_confirmation' => $passwordConfirmation],
            ['password' => $this->passwordRules()],
        )->validate();

        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            Password::broker(config('fortify.passwords'))->deleteToken($user);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        });

        return $user;
    }
}
