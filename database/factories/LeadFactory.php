<?php

namespace Database\Factories;

use App\Enums\PipelineStatus;
use App\Enums\Priority;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'lead_title' => fake()->sentence(3),
            'product_or_service' => fake()->words(2, true),
            'lead_source' => fake()->randomElement(['Website', 'Referral', 'Instagram']),
            'estimated_value' => fake()->numberBetween(1, 100) * 1_000_000,
            'priority' => Priority::Medium->value,
            'assigned_sales_id' => User::factory()->sales(),
        ];
    }

    /** Lead mengikuti Sales pemilik kontak, sesuai aturan aplikasi. */
    public function forContact(Contact $contact): static
    {
        return $this->state(fn () => [
            'contact_id' => $contact->id,
            'assigned_sales_id' => $contact->assigned_sales_id,
        ]);
    }

    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['assigned_sales_id' => $user->id]);
    }

    public function priority(Priority $priority): static
    {
        return $this->state(fn () => ['priority' => $priority->value]);
    }

    /** Status pipeline tidak mass-assignable, jadi diatur setelah dibuat. */
    public function stage(PipelineStatus $status): static
    {
        return $this->afterCreating(function (Lead $lead) use ($status) {
            $lead->forceFill([
                'pipeline_status' => $status->value,
                'closed_at' => $status->isActive() ? null : now(),
                'lost_reason' => $status === PipelineStatus::Lost ? 'Alasan uji' : null,
            ])->save();
        });
    }
}
