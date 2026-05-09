<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\StorageBucket;
use App\Models\StorageObject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_client_token_command_creates_client_bucket_and_token(): void
    {
        $this->artisan('storage:issue-client-token app-a --bucket=default')
            ->expectsOutputToContain('Storage API token created.')
            ->expectsOutputToContain('Client: app-a')
            ->expectsOutputToContain('Bucket: default')
            ->expectsOutputToContain('Token:')
            ->assertSuccessful();

        $this->assertDatabaseHas('api_clients', [
            'slug' => 'app-a',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('storage_buckets', [
            'slug' => 'default',
            'status' => 'active',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_client_can_upload_object_and_receive_metadata_with_temporary_download_url(): void
    {
        Storage::fake('storage_api');
        [$client, $bucket, $token] = $this->clientBucketAndToken();

        $response = $this->withToken($token)->postJson("/api/v1/buckets/{$bucket->slug}/objects", [
            'file' => UploadedFile::fake()->create('document.pdf', 16, 'application/pdf'),
            'key' => 'documents/document.pdf',
            'metadata' => [
                'source' => 'app-a',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.bucket', $bucket->slug)
            ->assertJsonPath('data.key', 'documents/document.pdf')
            ->assertJsonPath('data.original_filename', 'document.pdf')
            ->assertJsonPath('data.mime_type', 'application/pdf')
            ->assertJsonPath('data.metadata.source', 'app-a')
            ->assertJsonStructure([
                'data' => [
                    'object_id',
                    'checksum_sha256',
                    'download_url',
                    'download_url_expires_at',
                ],
            ]);

        $object = StorageObject::firstOrFail();

        $this->assertSame($client->id, $object->api_client_id);
        Storage::disk('storage_api')->assertExists($object->stored_path);
        $this->assertDatabaseHas('storage_access_logs', [
            'storage_object_id' => $object->id,
            'action' => 'upload',
            'status_code' => 201,
        ]);
    }

    public function test_client_can_read_metadata_and_generate_a_new_temporary_url(): void
    {
        Storage::fake('storage_api');
        [, $bucket, $token] = $this->clientBucketAndToken();
        $objectId = $this->uploadObject($bucket, $token);

        $this->withToken($token)
            ->getJson("/api/v1/objects/{$objectId}")
            ->assertOk()
            ->assertJsonPath('data.object_id', $objectId);

        $this->withToken($token)
            ->postJson("/api/v1/objects/{$objectId}/temporary-url")
            ->assertOk()
            ->assertJsonPath('data.object_id', $objectId)
            ->assertJsonStructure([
                'data' => [
                    'download_url',
                    'download_url_expires_at',
                ],
            ]);
    }

    public function test_signed_url_downloads_object_without_bearer_token(): void
    {
        Storage::fake('storage_api');
        [, $bucket, $token] = $this->clientBucketAndToken();

        $upload = $this->withToken($token)->postJson("/api/v1/buckets/{$bucket->slug}/objects", [
            'file' => UploadedFile::fake()->createWithContent('hello.txt', 'hello from storage api'),
            'key' => 'hello.txt',
        ])->assertCreated();

        $response = $this->flushHeaders()->get($upload->json('data.download_url'));

        $response->assertOk();
        $this->assertSame('hello from storage api', $response->streamedContent());
    }

    public function test_delete_removes_object_access_and_file(): void
    {
        Storage::fake('storage_api');
        [, $bucket, $token] = $this->clientBucketAndToken();
        $objectId = $this->uploadObject($bucket, $token);
        $object = StorageObject::where('uuid', $objectId)->firstOrFail();
        $storedPath = $object->stored_path;

        $this->withToken($token)
            ->deleteJson("/api/v1/objects/{$objectId}")
            ->assertOk()
            ->assertJsonPath('message', 'Object deleted.');

        Storage::disk('storage_api')->assertMissing($storedPath);

        $this->withToken($token)
            ->getJson("/api/v1/objects/{$objectId}")
            ->assertNotFound();
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->getJson('/api/v1/objects/invalid')
            ->assertUnauthorized();
    }

    public function test_client_cannot_access_another_clients_object(): void
    {
        Storage::fake('storage_api');
        [, $bucketA, $tokenA] = $this->clientBucketAndToken('app-a');
        [$clientB, , $tokenB] = $this->clientBucketAndToken('app-b');
        $objectId = $this->uploadObject($bucketA, $tokenA);
        $object = StorageObject::where('uuid', $objectId)->firstOrFail();

        $this->assertNotSame($clientB->id, $object->api_client_id);
        Auth::forgetGuards();

        $this->flushHeaders()
            ->withToken($tokenB)
            ->getJson("/api/v1/objects/{$objectId}")
            ->assertNotFound();

        $this->flushHeaders()
            ->withToken($tokenB)
            ->postJson("/api/v1/objects/{$objectId}/temporary-url")
            ->assertNotFound();
    }

    /**
     * @return array{0: ApiClient, 1: StorageBucket, 2: string}
     */
    private function clientBucketAndToken(string $slug = 'app-a'): array
    {
        $client = ApiClient::factory()->create([
            'name' => $slug,
            'slug' => $slug,
        ]);

        $bucket = StorageBucket::factory()->for($client)->create([
            'name' => 'Default',
            'slug' => 'default',
        ]);

        $token = $client->createToken('test-token', [
            'bucket:read',
            'object:read',
            'object:write',
            'object:delete',
        ])->plainTextToken;

        return [$client, $bucket, $token];
    }

    private function uploadObject(StorageBucket $bucket, string $token): string
    {
        return $this->withToken($token)->postJson("/api/v1/buckets/{$bucket->slug}/objects", [
            'file' => UploadedFile::fake()->create('photo.jpg', 12, 'image/jpeg'),
            'key' => 'images/photo.jpg',
        ])->assertCreated()->json('data.object_id');
    }
}
