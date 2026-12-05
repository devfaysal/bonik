<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateOperator extends Command
{
    protected $signature = 'bonik:user';

    protected $description = 'Create a Bonik administrator';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (at least 12 characters)'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => User::newPasswordRules(),
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($validator) {
            $role = AccessControl::ensureRoleExists('administrator');
            $user = User::create($validator->validated());
            $user->assignRole($role);
        }, attempts: 3);
        $this->info('Administrator created. You can now sign in to Bonik.');

        return self::SUCCESS;
    }
}
