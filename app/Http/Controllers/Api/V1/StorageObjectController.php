<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStorageObjectRequest;
use App\Http\Resources\StorageObjectResource;
use App\Models\ApiClient;
use App\Models\StorageBucket;
use App\Models\StorageObject;
use App\Services\StorageObjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageObjectController extends Controller
{
    public function __construct(private readonly StorageObjectService $storageObjects)
    {
    }

    public function store(StoreStorageObjectRequest $request, string $bucket): StorageObjectResource
    {
        /** @var ApiClient $client */
        $client = $request->user();
        $storageBucket = $this->findBucketForClient($client, $bucket);

        $object = $this->storageObjects->store(
            $client,
            $storageBucket,
            $request->file('file'),
            $request->string('key')->toString() ?: null,
            $request->validated('metadata')
        )->load('bucket');

        $temporaryUrl = $this->storageObjects->temporaryDownloadUrl($object);
        $this->storageObjects->log($request, 'upload', 201, $object, $storageBucket);

        return new StorageObjectResource(
            $object,
            $temporaryUrl['download_url'],
            $temporaryUrl['download_url_expires_at']
        );
    }

    public function show(Request $request, StorageObject $object): StorageObjectResource
    {
        $this->authorizeObject($request, $object);
        $object->load('bucket');

        $this->storageObjects->log($request, 'metadata_read', 200, $object);

        return new StorageObjectResource($object);
    }

    public function temporaryUrl(Request $request, StorageObject $object): JsonResponse
    {
        $this->authorizeObject($request, $object);

        $temporaryUrl = $this->storageObjects->temporaryDownloadUrl($object);
        $this->storageObjects->log($request, 'temporary_url', 200, $object);

        return response()->json([
            'data' => [
                'object_id' => $object->uuid,
                'download_url' => $temporaryUrl['download_url'],
                'download_url_expires_at' => $temporaryUrl['download_url_expires_at']->toISOString(),
            ],
        ]);
    }

    public function download(Request $request, StorageObject $object): StreamedResponse
    {
        $this->storageObjects->log($request, 'download', 200, $object);

        return $this->storageObjects->download($object);
    }

    public function destroy(Request $request, StorageObject $object): JsonResponse
    {
        $this->authorizeObject($request, $object);

        $this->storageObjects->delete($object);
        $this->storageObjects->log($request, 'delete', 200, $object);

        return response()->json([
            'message' => 'Object deleted.',
        ]);
    }

    private function findBucketForClient(ApiClient $client, string $bucket): StorageBucket
    {
        return $client->buckets()
            ->where('slug', $bucket)
            ->where('status', 'active')
            ->firstOrFail();
    }

    private function authorizeObject(Request $request, StorageObject $object): void
    {
        /** @var ApiClient $client */
        $client = $request->user();

        abort_unless($object->api_client_id === $client->id && $object->status === 'active', 404);
    }
}
