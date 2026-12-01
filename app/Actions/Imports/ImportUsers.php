<?php

namespace App\Actions\Imports;

use App\Actions\Invitations\GenerateActivationLink;
use App\Concerns\ProfileValidationRules;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ImportUsers
{
    use ProfileValidationRules;

    public const MAX_ROWS = 500;

    /** The columns of the file, in the order of the template. */
    public const COLUMNS = ['name', 'email', 'role'];

    public function __construct(
        private ReadSpreadsheet $readSpreadsheet,
        private GenerateActivationLink $generateActivationLink,
    ) {}

    /**
     * Create an account for every row, or none when any row is invalid.
     *
     * The accounts start pending, like those made one by one. Their activation
     * links are not shown, since the plain link exists only once: generate
     * them again from the users page.
     *
     * @return array{created: int, errors: list<array{row: int, messages: list<string>}>}
     */
    public function handle(UploadedFile $file): array
    {
        $rows = $this->readSpreadsheet->handle($file);

        if ($rows === []) {
            return $this->failed(__('The file has no rows to import.'));
        }

        if (count($rows) > self::MAX_ROWS) {
            return $this->failed(__('The file has too many rows.'));
        }

        $errors = $this->errors($rows);

        if ($errors !== []) {
            return ['created' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as ['values' => $values]) {
                $user = User::create([
                    'name' => $values['name'],
                    'email' => $this->email($values['email']),
                    'password' => Str::random(40),
                ]);

                $user->assignRole(strtolower($values['role']));
                $this->generateActivationLink->handle($user);
            }
        });

        return ['created' => count($rows), 'errors' => []];
    }

    /**
     * @return array{created: int, errors: list<array{row: int, messages: list<string>}>}
     */
    private function failed(string $message): array
    {
        return ['created' => 0, 'errors' => [['row' => 1, 'messages' => [$message]]]];
    }

    /**
     * @param  list<array{row: int, values: array<string, string>}>  $rows
     * @return list<array{row: int, messages: list<string>}>
     */
    private function errors(array $rows): array
    {
        $roles = Role::query()->where('guard_name', 'web')->pluck('name')->all();
        $seen = [];
        $errors = [];

        foreach ($rows as ['row' => $number, 'values' => $values]) {
            $values = [
                ...array_fill_keys(self::COLUMNS, ''),
                ...$values,
            ];
            $values['email'] = $this->email($values['email']);
            $values['role'] = strtolower($values['role']);

            $messages = Validator::make($values, [
                ...$this->profileRules(),
                'role' => ['required', 'string', Rule::in($roles)],
            ])->errors()->all();

            if ($values['email'] !== '' && isset($seen[$values['email']])) {
                $messages[] = __('The email address appears more than once in the file.');
            }

            $seen[$values['email']] ??= $number;

            if ($messages !== []) {
                $errors[] = ['row' => $number, 'messages' => array_values($messages)];
            }
        }

        return $errors;
    }

    private function email(string $email): string
    {
        return config('fortify.lowercase_usernames') ? Str::lower($email) : $email;
    }
}
