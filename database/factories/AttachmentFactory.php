<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kind = fake()->randomElement(['pdf', 'docx', 'xlsx', 'pptx', 'image', 'other']);

        $mime = match ($kind) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'image' => 'image/jpeg',
            default => 'application/zip',
        };

        return [
            'user_id' => User::factory(),
            'message_id' => Message::factory(),
            'filename' => Str::kebab(fake()->words(2, true)).'.'.match ($kind) {
                'pdf' => 'pdf',
                'docx' => 'docx',
                'xlsx' => 'xlsx',
                'pptx' => 'pptx',
                'image' => 'jpg',
                default => 'zip',
            },
            'mime_type' => $mime,
            'size' => fake()->numberBetween(1024, 5_000_000),
            'disk' => 'local',
            'path' => null,
            'is_starred' => false,
        ];
    }

    public function image(): static
    {
        return $this->state(fn () => [
            'mime_type' => 'image/jpeg',
            'filename' => Str::kebab(fake()->words(2, true)).'.jpg',
        ]);
    }

    public function document(): static
    {
        return $this->state(fn () => [
            'mime_type' => 'application/pdf',
            'filename' => Str::kebab(fake()->words(2, true)).'.pdf',
        ]);
    }
}
