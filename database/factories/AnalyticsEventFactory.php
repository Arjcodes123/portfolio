<?php

namespace Database\Factories;

use App\Models\AnalyticsEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnalyticsEvent>
 */
class AnalyticsEventFactory extends Factory
{
    protected $model = AnalyticsEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurred_at' => now(),
            'name' => 'page_view',
            'path' => '/'.fake()->slug(2).'/',
            'device' => 'desktop',
            'visitor' => fake()->regexify('[a-f0-9]{16}'),
        ];
    }
}
