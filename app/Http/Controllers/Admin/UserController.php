<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Exports\StreamSpreadsheet;
use App\Actions\Invitations\GenerateActivationLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    /**
     * Show the user accounts.
     */
    public function index(UserIndexRequest $request): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => $this->filteredUsers($request)
                ->paginate($request->perPage())
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->all(),
                    'status' => $user->activationStatus(),
                ]),
            'query' => $request->tableState(),
            'roles' => $request->roleNames(),
        ]);
    }

    /**
     * Download every account matching the search, filters and sorting of the table.
     */
    public function export(UserIndexRequest $request, StreamSpreadsheet $streamSpreadsheet): StreamedResponse
    {
        $users = $this->filteredUsers($request)->lazy(500)->map(fn (User $user): array => [
            $user->name,
            $user->email,
            $user->roles->pluck('name')->implode(', '),
            __(ucfirst($user->activationStatus())),
        ]);

        return $streamSpreadsheet->handle(
            'users-'.now()->format('Y-m-d').'.xlsx',
            [__('Name'), __('Email address'), __('Role'), __('Status')],
            $users,
        );
    }

    /**
     * Get the accounts matching the search, filters and sorting of the table.
     *
     * @return Builder<User>
     */
    private function filteredUsers(UserIndexRequest $request): Builder
    {
        $search = $request->search();
        $roles = $request->selected('role');
        $statuses = $request->selected('status');

        return User::query()
            ->with('roles:id,name')
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'email'], 'ilike', $request->searchPattern()))
            ->when($roles !== [], fn (Builder $query) => $query->whereHas('roles', fn (Builder $query) => $query->whereIn('name', $roles)))
            ->when($statuses !== [], fn (Builder $query) => $query->withActivationStatus($statuses))
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id');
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

        // Back to the list as it was, keeping its search, filters and page.
        return back();
    }

    /**
     * Change the name, email address and role of an account.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, __('You cannot edit your own account here.'));

        DB::transaction(function () use ($request, $user): void {
            $user->fill($request->safe()->only(['name', 'email']));

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->syncRoles($request->validated('role'));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return back();
    }

    /**
     * Permanently delete an account.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, __('You cannot delete your own account here.'));

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return back();
    }
}
