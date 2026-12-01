<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\SignIn;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const LIST_LIMIT = 5;

    /**
     * Show the dashboard. A prop is sent only to users who may see its data,
     * and is deferred so the page does not wait for the queries behind it.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $props = [];

        if ($user?->can(Permission::ManageUsers->value)) {
            $props['userStats'] = Inertia::defer(fn (): array => $this->userStats(), 'users');
        }

        if ($user?->can(Permission::ViewAuditLog->value)) {
            $props['recentSignIns'] = Inertia::defer(fn (): array => $this->recentSignIns(), 'activity');
            $props['failedSignIns'] = Inertia::defer(fn (): int => $this->failedSignInsOfTheLastDay(), 'activity');
            $props['recentChanges'] = Inertia::defer(fn (): array => $this->recentChanges(), 'activity');
        }

        return Inertia::render('dashboard', $props);
    }

    /**
     * Count the accounts, in total and by activation status.
     *
     * @return array{total: int, active: int, pending: int, expired: int, deactivated: int}
     */
    private function userStats(): array
    {
        $count = fn (string $status): int => User::query()->withActivationStatus([$status])->count();

        return [
            'total' => User::query()->count(),
            'active' => $count('active'),
            'pending' => $count('pending'),
            'expired' => $count('expired'),
            'deactivated' => $count('deactivated'),
        ];
    }

    /**
     * @return list<array{id: int, createdAt: string, email: string|null, successful: bool, method: string}>
     */
    private function recentSignIns(): array
    {
        return array_values(SignIn::query()
            ->latest()
            ->latest('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (SignIn $signIn): array => [
                'id' => $signIn->id,
                'createdAt' => $signIn->created_at->toIso8601String(),
                'email' => $signIn->email,
                'successful' => $signIn->successful,
                'method' => $signIn->method->label(),
            ])
            ->all());
    }

    private function failedSignInsOfTheLastDay(): int
    {
        return SignIn::query()
            ->where('successful', false)
            ->where('created_at', '>=', now()->subDay())
            ->count();
    }

    /**
     * @return list<array{id: int, createdAt: string, event: string, actor: string|null, subject: string}>
     */
    private function recentChanges(): array
    {
        return array_values(AuditLog::query()
            ->latest()
            ->latest('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'createdAt' => $log->created_at->toIso8601String(),
                'event' => $log->event->label(),
                'actor' => $log->actor_name,
                'subject' => $log->subject_label,
            ])
            ->all());
    }
}
