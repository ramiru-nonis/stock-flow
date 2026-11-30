<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to create an owner (besides the development seeder). It needs
 * server access, so no web or API user can ever create one.
 */
class CreateOwner extends Command
{
    protected $signature = 'shop:create-owner';

    protected $description = 'Create a shop owner account';

    public function handle(): int
    {
        $data = [
            'name' => text('Owner name', required: true),
            'email' => strtolower(text('Owner email', required: true)),
            'password' => password('Password', required: true),
            'password_confirmation' => password('Confirm password', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $owner = new User($validator->safe()->only(['name', 'email', 'password']));
        $owner->forceFill(['role' => UserRole::Owner, 'email_verified_at' => now()])->save();

        $this->components->info("Owner account created for {$owner->email}.");

        return self::SUCCESS;
    }
}
