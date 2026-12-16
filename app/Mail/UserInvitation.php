<?php

namespace App\Mail;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The invite a new user gets: a link to set their own password through the password-reset
 * flow. Plain Laravel styling until the themed mail layout lands.
 */
class UserInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $setPasswordUrl) {}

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
