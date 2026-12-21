<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'message_id' => null,
            'whatsapp_session_id' => null,
            'title' => fake()->sentence(3),
            'course' => fake()->randomElement(['Basis Data', 'Jarkom', 'PWeb', 'Statistika']),
            'source_label' => 'Dari '.fake()->firstName(),
            'from_lecturer' => false,
            'due_at' => now()->addDays(fake()->numberBetween(1, 7))->setTime(23, 59),
            'status' => Task::STATUS_TODO,
            'position' => 0,
            'confirmed_at' => now(),
            'completed_at' => null,
        ];
    }

    public function detected(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_DETECTED,
            'confirmed_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_IN_PROGRESS,
        ]);
    }

    public function done(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_DONE,
            'completed_at' => now(),
        ]);
    }

    public function fromLecturer(): static
    {
        return $this->state(fn () => [
            'from_lecturer' => true,
        ]);
    }
}
