<?php

namespace Database\Factories;

use App\Models\Chat;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chat>
 */
class ChatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isGroup = fake()->boolean();

        return [
            'user_id' => User::factory(),
            'whatsapp_session_id' => WhatsappSession::factory(),
            'whatsapp_id' => ($isGroup ? fake()->numberBetween(100000, 999999) : '62'.fake()->numerify('##########')).($isGroup ? '@g.us' : '@c.us'),
            'name' => fake()->words(3, true),
            'type' => $isGroup ? 'group' : 'contact',
            'priority' => fake()->numberBetween(1, 3),
            'is_tracked' => fake()->boolean(70),
        ];
    }

    public function tracked(): static
    {
        return $this->state(fn () => ['is_tracked' => true]);
    }

    public function group(): static
    {
        return $this->state(fn () => ['type' => 'group']);
    }

    public function contact(): static
    {
        return $this->state(fn () => ['type' => 'contact']);
    }
}
