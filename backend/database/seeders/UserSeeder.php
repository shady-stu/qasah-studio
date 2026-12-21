<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'مدير قصّة ستوديو',
                'email' => strtolower((string) config('qasah.demo.admin_email', 'admin@qasahstudio.ps')),
                'password' => (string) config('qasah.demo.admin_password', ''),
                'role' => UserRole::Admin->value,
            ],
            [
                'name' => 'محرّر قصّة ستوديو',
                'email' => strtolower((string) config('qasah.demo.editor_email', 'editor@qasahstudio.ps')),
                'password' => (string) config('qasah.demo.editor_password', ''),
                'role' => UserRole::Editor->value,
            ],
        ];

        foreach ($accounts as $account) {
            if (trim($account['password']) === '') {
                $envKey = $account['role'] === 'admin' ? 'DEMO_ADMIN_PASSWORD' : 'DEMO_EDITOR_PASSWORD';
                if ($this->command) {
                    $this->command->warn("Skipping demo {$account['role']} ({$account['email']}): {$envKey} is blank in backend/.env.");
                }

                continue;
            }

            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $user->name = $account['name'];
            $user->role = $account['role'];
            $user->is_active = true;
            if (! $user->exists || ! Hash::check($account['password'], (string) $user->password)) {
                $user->password = $account['password'];
            }
            $user->save();
        }
    }
}
