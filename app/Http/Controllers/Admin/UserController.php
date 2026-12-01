<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Invitations\GenerateActivationLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Show the user accounts and the invitation form.
     */
    public function index(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->with('roles:id,name')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(25)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->all(),
                    'status' => $user->activationStatus(),
                ]),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Register a new user and generate their activation link.
     */
    public function store(StoreUserRequest $request, GenerateActivationLink $generateActivationLink): RedirectResponse
    {
        [$user, $link] = DB::transaction(function () use ($request, $generateActivationLink): array {
            $user = User::create([
                ...$request->safe()->only(['name', 'email']),
                'password' => Str::random(40),
            ]);

            $user->assignRole($request->validated('role'));

            return [$user, $generateActivationLink->handle($user)];
        });

        Inertia::flash([
            'activationLink' => [
                'name' => $user->name,
                'url' => $link['url'],
                'expiresAt' => $link['expiresAt']->toIso8601String(),
            ],
            'toast' => ['type' => 'success', 'message' => __('User created.')],
        ]);

        return to_route('admin.users.index');
    }
}
