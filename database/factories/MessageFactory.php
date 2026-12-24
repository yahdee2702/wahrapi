<?php

namespace Database\Factories;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sender = fake()->firstName();

        return [
            'user_id' => User::factory(),
            'chat_id' => Chat::factory(),
            'whatsapp_id' => fake()->uuid(),
            'sender_id' => '62'.fake()->numerify('##########').'@c.us',
            'sender_name' => $sender,
            'body' => fake()->sentence(),
            'sent_at' => now()->subMinutes(fake()->numberBetween(0, 1440)),
            'is_starred' => false,
        ];
    }

    public function starred(): static
    {
        return $this->state(fn () => ['is_starred' => true]);
    }
}
