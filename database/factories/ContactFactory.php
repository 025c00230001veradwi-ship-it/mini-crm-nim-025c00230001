<?php

namespace Database\Factories;

use App\Enums\ContactType;
use App\Enums\LifecycleStatus;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Contact> */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'contact_type' => ContactType::Individual->value,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'city' => fake()->city(),
            'lifecycle_status' => LifecycleStatus::Prospect->value,
            'assigned_sales_id' => fn () => User::factory()->sales(),
        ];
    }

    public function company(): static
    {
        return $this->state(fn () => [
            'contact_type' => ContactType::Company->value,
            'company_name' => fake()->company(),
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn () => ['lifecycle_status' => LifecycleStatus::Customer->value]);
    }

    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['assigned_sales_id' => $user->id]);
    }
}
