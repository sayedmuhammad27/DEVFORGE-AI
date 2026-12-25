<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateDirectorCommand extends Command
{
    protected $signature = 'devforge:create-director {--name= : Full name} {--email= : Email address} {--password= : Password (omit to prompt securely)}';

    protected $description = 'Create the Human Director account for DEVFORGE AI';

    public function handle(AuditService $audit): int
    {
        $name = $this->option('name') ?: $this->ask('Human Director name');
        $email = $this->option('email') ?: $this->ask('Email address');
        $password = $this->option('password') ?: $this->secret('Password (min 12 characters)');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:180', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'role' => 'human_director',
            'title' => 'Human Director & Owner',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => $password,
        ]);

        $audit->recordUserAction($user, 'director.account_created', 'user', $user->id, 'high', ['email' => $user->email]);
        $this->info("Human Director account created for {$user->email}.");

        return self::SUCCESS;
    }
}
