<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SignInMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SignInIndexRequest;
use App\Models\SignIn;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class SignInController extends Controller
{
    /**
     * Show the successful and failed sign-ins, newest first.
     */
    public function index(SignInIndexRequest $request): Response
    {
        $search = $request->search();
        $results = $request->selected('result');
        $methods = $request->selected('method');

        return Inertia::render('admin/sign-ins/index', [
            'signIns' => SignIn::query()
                ->when($search !== '', fn (Builder $query) => $query->whereAny(
                    ['email', 'ip_address'],
                    'ilike',
                    $request->searchPattern(),
                ))
                // Choosing both results is the same as choosing neither.
                ->when(count($results) === 1, fn (Builder $query) => $query->where('successful', $results === ['successful']))
                ->when($methods !== [], fn (Builder $query) => $query->whereIn('method', $methods))
                ->orderBy($request->sortColumn(), $request->sortDirection())
                ->orderBy('id', $request->sortDirection())
                ->simplePaginate($request->perPage())
                ->withQueryString()
                ->through(fn (SignIn $signIn): array => [
                    'id' => $signIn->id,
                    'createdAt' => $signIn->created_at->toIso8601String(),
                    'email' => $signIn->email,
                    'successful' => $signIn->successful,
                    'method' => $signIn->method->label(),
                    'ipAddress' => $signIn->ip_address,
                    'userAgent' => $signIn->user_agent,
                ]),
            'query' => $request->tableState(),
            'methods' => array_map(
                fn (SignInMethod $method): array => ['value' => $method->value, 'label' => $method->label()],
                SignInMethod::cases(),
            ),
        ]);
    }
}
