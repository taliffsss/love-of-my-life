<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * Sets a new password on an existing account without the e-mailed code: for the operator, from bin/reset-password.php (for example for the
 * administrator after the accounts were copied to a new database, or when its password is lost). It does what the "Forgot password" form does
 * at its end (the password is hashed by the model, a pending reset code is cleared, an unconfirmed e-mail counts as confirmed because the operator
 * vouches for it), and nothing else: the account's role, plan and status stay as they are, and it never creates an account.
 */
final class AccountPassword
{
    public const MIN_LENGTH = 12;

    /**
     * @return array{id:int,is_admin:bool,active:bool}
     *
     * @throws \InvalidArgumentException the e-mail or the password is not acceptable
     * @throws \DomainException          no account has that e-mail (a deleted account has to be restored first, see bin/trash.php)
     */
    public function set(string $email, string $password, ?\DateTimeImmutable $now = null): array
    {
        $email = User::normaliseEmail($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Give the e-mail address of the account.');
        }
        if (mb_strlen($password) < self::MIN_LENGTH) {
            throw new \InvalidArgumentException('The new password needs at least ' . self::MIN_LENGTH . ' characters.');
        }
        $user = User::query()->withoutCache()->useWritePdo()->where('email', $email)->first();
        if (!$user instanceof User) {
            throw new \DomainException('No account has that e-mail address (a deleted account has to be restored first).');
        }
        $user->forceFill([
            'password' => $password, // hashed by the model cast
            'reset_code_hash' => null, 'reset_expires_at' => null, 'reset_attempts' => 0,
            'email_verified_at' => $user->email_verified_at ?? ($now ?? new \DateTimeImmutable()),
        ])->save();

        return ['id' => (int) $user->id, 'is_admin' => (bool) $user->is_admin, 'active' => $user->isActive()];
    }
}
