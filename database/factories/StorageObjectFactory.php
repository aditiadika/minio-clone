<?php

namespace Database\Factories;

use App\Models\ApiClient;
use App\Models\StorageBucket;
use App\Models\StorageObject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StorageObject>
 */
class StorageObjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $client = ApiClient::factory();
        $bucket = StorageBucket::factory()->for($client);
        $uuid = (string) Str::ulid();

        return [
            'uuid' => $uuid,
            'api_client_id' => $client,
            'storage_bucket_id' => $bucket,
            'object_key' => 'uploads/'.$uuid.'.txt',
            'original_filename' => 'document.txt',
            'stored_path' => 'fake/client/bucket/'.$uuid.'.txt',
            'disk' => 'storage_api',
            'mime_type' => 'text/plain',
            'extension' => 'txt',
            'size_bytes' => 12,
            'checksum_sha256' => hash('sha256', 'hello world'),
            'visibility' => 'private',
            'status' => 'active',
            'metadata' => [],
            'uploaded_at' => now(),
        ];
    }
}
