<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Tells the administrators that an invited user has finished activating their account.
 *
 * The text is stored as English with `{{name}}` placeholders, like every
 * string of the interface, and translated by the page that shows it.
 */
class AccountActivated extends Notification
{
    public function __construct(public User $user) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{message: string, params: array<string, string>, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => '{{name}} activated their account.',
            'params' => ['name' => $this->user->name],
            'url' => route('admin.users.index', ['search' => $this->user->email], absolute: false),
        ];
    }
}
