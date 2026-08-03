<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => $this->faker->randomElement(['email', 'telegram']),
            'message' => $this->faker->realText(100),
            'status_const' => NotificationStatus::PENDING,
            'attempts' => 0,
        ];
    }

    public function sent(): self
    {
        return $this->state(fn (): array => [
            'status_const' => NotificationStatus::SENT,
            'attempts' => 1,
            'sent_at' => now(),
        ]);
    }

    public function failed(): self
    {
        return $this->state(fn (): array => [
            'status_const' => NotificationStatus::FAILED,
            'attempts' => 5,
            'last_error' => 'Канал недоступен',
        ]);
    }
}
