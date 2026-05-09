<?php

namespace Database\Factories;

use App\Models\ApiClient;
use App\Models\StorageAccessLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StorageAccessLog>
 */
class StorageAccessLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'api_client_id' => ApiClient::factory(),
            'action' => 'metadata_read',
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'status_code' => 200,
            'message' => null,
        ];
    }
}
