<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampusHelpDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \RuntimeException('Demo accounts are for local development only.');
        }

        $accounts = [
            ['Demo Requester', 'requester@example.test', User::ROLE_REQUESTER],
            ['Demo Officer', 'officer@example.test', User::ROLE_ICT_OFFICER],
            ['Demo Admin', 'admin@example.test', User::ROLE_ADMIN],
        ];

        $created = DB::transaction(function () use ($accounts) {
            $created = [];
            foreach ($accounts as [$name, $email, $role]) {
                if (User::where('email', $email)->exists()) {
                    continue;
                }

                $password = Str::random(24);
                $user = new User(compact('name', 'email', 'password'));
                $user->is_active = true;
                $user->role = $role;
                $user->save();
                $created[$email] = $password;
            }

            return $created;
        });

        foreach ($created as $email => $password) {
            $this->command->line($email.'  '.$password);
        }
        $this->command->info(count($created).' accounts created. Existing accounts were unchanged.');
    }
}
