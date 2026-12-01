<?php

namespace App\Actions\Audit;

use App\Enums\SignInMethod;
use App\Models\SignIn;
use App\Models\User;
use Illuminate\Support\Str;

class RecordSignIn
{
    /**
     * Add a sign-in to the history.
     *
     * The email address and user agent come from the visitor, so they are cut to
     * size and cleared of bytes the database would refuse.
     */
    public function handle(bool $successful, SignInMethod $method, ?User $user = null, ?string $email = null): void
    {
        SignIn::create([
            'user_id' => $user?->id,
            'email' => $this->clean($user->email ?? $email, 255),
            'successful' => $successful,
            'method' => $method,
            'ip_address' => request()->ip(),
            'user_agent' => $this->clean(request()->userAgent(), 500),
        ]);
    }

    private function clean(?string $value, int $length): ?string
    {
        return $value === null ? null : Str::substr(str_replace("\0", '', mb_scrub($value)), 0, $length);
    }
}
