<?php

namespace Database\Factories;

use App\Models\ApiClient;
use App\Models\StorageBucket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StorageBucket>
 */
class StorageBucketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'api_client_id' => ApiClient::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'visibility' => 'private',
            'status' => 'active',
        ];
    }
}
