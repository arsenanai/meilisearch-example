<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::disableQueryLog();

        $user = User::factory()->create([
            'name'  => 'Test User',
            'email' => 'test@example.com',
        ]);

        $userId    = (int) $user->id;
        $email     = $user->email;
        $now       = now()->toDateTimeString();
        $total     = 1_000_000;
        $chunkSize = 1_000;

        $pdo     = DB::getPdo();
        $columns = '(user_id, username, name, bio, email, likes_count, last_scraped_at, created_at, updated_at)';
        $placeholder = implode(',', array_fill(0, 9, '?'));

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("INSERT INTO profiles {$columns} VALUES ({$placeholder})");

            for ($i = 1; $i <= $total; $i++) {
                $stmt->execute([
                    $userId,
                    'user_' . $i,
                    'User ' . $i,
                    'Bio ' . $i,
                    $email,
                    mt_rand(0, 500_000),
                    $now,
                    $now,
                    $now,
                ]);

                if ($i % $chunkSize === 0) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
