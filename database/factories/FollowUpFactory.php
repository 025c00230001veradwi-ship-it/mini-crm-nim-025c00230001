<?php

namespace Database\Factories;

use App\Enums\FollowUpChannel;
use App\Models\FollowUp;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FollowUp> */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'activity_datetime' => now()->subDay(),
            'channel' => FollowUpChannel::Phone->value,
            'activity_summary' => fake()->sentence(),
            'next_followup_at' => null,
        ];
    }

    public function scheduledAt(\DateTimeInterface $when): static
    {
        return $this->state(fn () => ['next_followup_at' => $when, 'next_action' => 'Hubungi kembali']);
    }
}
