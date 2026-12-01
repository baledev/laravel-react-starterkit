<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(),
            // A form with nothing ticked sends no permissions at all.
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(Permission::class)],
        ];
    }

    /**
     * Get the permissions the role should have.
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_values($this->validated('permissions', []));
    }

    /**
     * Get the validation rules of the role name.
     *
     * @return array<mixed>
     */
    protected function nameRules(): array
    {
        return [
            'bail',
            'required',
            'string',
            'max:50',
            // The permission package reads "|" as a list of roles, so punctuation is limited.
            'regex:/^\p{L}[\p{L}\p{M}\p{N} _-]*\z/u',
            // Names that differ only in case would look the same in the interface.
            function (string $attribute, string $value, Closure $fail): void {
                $isTaken = Role::query()
                    ->where('guard_name', 'web')
                    ->whereRaw('lower(name) = lower(?)', [$value])
                    ->when($this->ignoredRole(), fn (Builder $query, Role $role) => $query->whereKeyNot($role->getKey()))
                    ->exists();

                if ($isTaken) {
                    $fail('validation.unique')->translate();
                }
            },
        ];
    }

    /**
     * Get the role whose own name does not count as taken.
     */
    protected function ignoredRole(): ?Role
    {
        return null;
    }
}
