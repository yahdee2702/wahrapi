<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WhatsappSession>
 */
class WhatsappSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $secret = Str::random(64);

        return [
            'user_id' => User::factory(),
            'session_name' => 'sess-'.Str::lower(Str::random(8)),
            'display_name' => 'Akun '.fake()->firstName(),
            'status' => 'disconnected',
            'waha_status' => null,
            'current_step' => 1,
            'secret_hash' => $secret,
            'connected_phone' => null,
            'connected_at' => null,
            'disconnected_at' => null,
        ];
    }

    public function connected(): static
    {
        return $this->state(fn () => [
            'status' => 'connected',
            'waha_status' => 'working',
            'connected_at' => now(),
        ]);
    }
}
