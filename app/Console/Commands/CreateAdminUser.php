<?php

namespace App\Console\Commands;

use App\Actions\Invitations\GenerateActivationLink;
use App\Concerns\ProfileValidationRules;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('user:create-admin {email? : Email address of the administrator} {--name= : Name, used when the account does not exist yet}')]
#[Description('Create an administrator, or promote an existing user, and print an activation link')]
class CreateAdminUser extends Command
{
    use ProfileValidationRules;

    /**
     * Execute the console command.
     */
    public function handle(GenerateActivationLink $generateActivationLink): int
    {
        $email = Str::lower((string) ($this->argument('email') ?? $this->ask('Email address')));

        $this->callSilently('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);

        $user = User::where('email', $email)->first();

        if ($user === null) {
            $validator = Validator::make([
                'name' => $this->option('name') ?? $this->ask('Name'),
                'email' => $email,
            ], $this->profileRules());

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->components->error($error);
                }

                return self::FAILURE;
            }

            $user = User::create([...$validator->validated(), 'password' => Str::random(40)]);
        }

        $user->assignRole(Role::ADMINISTRATOR);

        if ($user->is_active && ! $this->confirm('This account is already active. Reset its password and generate a new activation link?')) {
            $this->components->info("{$user->email} is an administrator. The password was not changed.");

            return self::SUCCESS;
        }

        $link = $generateActivationLink->handle($user, isRecovery: true);

        $this->components->info("Activation link for {$user->email}, valid until {$link['expiresAt']->toDateTimeString()}:");
        $this->line($link['url']);

        return self::SUCCESS;
    }
}
