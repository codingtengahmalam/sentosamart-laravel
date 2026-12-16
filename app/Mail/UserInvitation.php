<?php

namespace App\Mail;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Password;

/**
 * The invite a new user gets: a link to set their own password through the password-reset
 * flow, in the Sentosa Mart mail theme.
 */
class UserInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $setPasswordUrl) {}

    /**
     * The invite for a user, with a new set-password link: a password-reset token that replaces
     * any earlier one.
     */
    public static function for(User $user): self
    {
        $token = Password::broker(config('fortify.passwords'))->createToken($user);

        return new self(
            user: $user,
            setPasswordUrl: route('password.reset', ['token' => $token, 'email' => $user->email]),
        );
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Atur kata sandi akun Sentosa Mart',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.user-invitation',
            with: [
                'roleLabel' => $this->user->role->label(),
                'assignment' => match ($this->user->role) {
                    Role::RegionalManager => 'Wilayah '.$this->user->assignedRegion?->name,
                    Role::StoreManager => $this->user->assignedStore?->name,
                    default => 'Semua toko',
                },
                'validForDays' => intdiv((int) config('auth.passwords.'.config('fortify.passwords').'.expire'), 24 * 60),
            ],
        );
    }
}
