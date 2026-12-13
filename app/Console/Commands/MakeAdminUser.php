<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MakeAdminUser extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create the first administrator account from the command line.';

    public function handle(ActivityLogService $activityLogService): int
    {
        $name = $this->ask('Administrator name');
        $email = $this->ask('Administrator email');
        $password = $this->secret('Password (at least 12 characters)');
        $passwordConfirmation = $this->secret('Confirm password');

        try {
            $validated = Validator::make([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12', 'confirmed'],
            ])->validate();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($validated, $activityLogService): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->forceFill([
                'role' => UserRole::Admin,
                'is_active' => true,
            ])->save();

            $activityLogService->record(
                'user.admin_created',
                $user,
                'Initial administrator account created from the console.',
                ['role' => UserRole::Admin->value],
                $user,
            );

            return $user;
        });

        $this->info("Administrator account created for {$user->email}.");

        return self::SUCCESS;
    }
}
