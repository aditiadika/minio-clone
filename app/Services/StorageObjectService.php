<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\StorageAccessLog;
use App\Models\StorageBucket;
use App\Models\StorageObject;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageObjectService
{
    public const DISK = 'storage_api';

    public function store(ApiClient $client, StorageBucket $bucket, UploadedFile $file, ?string $key, ?array $metadata): StorageObject
    {
        $objectKey = $this->normalizeObjectKey($key, $file);

        if ($bucket->objects()->withTrashed()->where('object_key', $objectKey)->exists()) {
            throw ValidationException::withMessages([
                'key' => ['The object key already exists in this bucket.'],
            ]);
        }

        $objectUuid = (string) Str::ulid();
        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension();
        $storedPath = $this->storedPath($client, $bucket, $objectUuid, $extension);
        $checksum = hash_file('sha256', $file->getRealPath());

        Storage::disk(self::DISK)->put($storedPath, file_get_contents($file->getRealPath()));

        return StorageObject::create([
            'uuid' => $objectUuid,
            'storage_bucket_id' => $bucket->id,
            'api_client_id' => $client->id,
            'object_key' => $objectKey,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'disk' => self::DISK,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'size_bytes' => $file->getSize(),
            'checksum_sha256' => $checksum,
            'visibility' => 'private',
            'status' => 'active',
            'metadata' => $metadata,
            'uploaded_at' => now(),
        ]);
    }

    public function temporaryDownloadUrl(StorageObject $object, ?Carbon $expiresAt = null): array
    {
        $expiresAt ??= now()->addMinutes(15);

        return [
            'download_url' => URL::temporarySignedRoute(
                'api.v1.objects.download',
                $expiresAt,
                ['object' => $object->uuid]
            ),
            'download_url_expires_at' => $expiresAt,
        ];
    }

    public function download(StorageObject $object): StreamedResponse
    {
        if ($object->status !== 'active' || ! Storage::disk($object->disk)->exists($object->stored_path)) {
            abort(404);
        }

        return Storage::disk($object->disk)->download($object->stored_path, $object->original_filename);
    }

    public function delete(StorageObject $object): void
    {
        Storage::disk($object->disk)->delete($object->stored_path);

        $object->forceFill([
            'status' => 'deleted',
        ])->save();

        $object->delete();
    }

    public function log(Request $request, string $action, int $statusCode, ?StorageObject $object = null, ?StorageBucket $bucket = null, ?string $message = null): void
    {
        /** @var ApiClient|null $client */
        $client = $request->user();

        StorageAccessLog::create([
            'api_client_id' => $client?->id ?? $object?->api_client_id ?? $bucket?->api_client_id,
            'storage_bucket_id' => $bucket?->id ?? $object?->storage_bucket_id,
            'storage_object_id' => $object?->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status_code' => $statusCode,
            'message' => $message,
        ]);
    }

    private function normalizeObjectKey(?string $key, UploadedFile $file): string
    {
        if ($key === null || $key === '') {
            $extension = $file->getClientOriginalExtension() ?: $file->guessExtension();

            return Str::ulid().($extension ? '.'.$extension : '');
        }

        $normalized = Str::of($key)
            ->replace('\\', '/')
            ->trim('/')
            ->replaceMatches('#/+#', '/')
            ->toString();

        if ($normalized === '' || str_contains($normalized, '../') || str_contains($normalized, '/..') || $normalized === '..') {
            throw ValidationException::withMessages([
                'key' => ['The object key is invalid.'],
            ]);
        }

        return $normalized;
    }

    private function storedPath(ApiClient $client, StorageBucket $bucket, string $objectUuid, ?string $extension): string
    {
        return sprintf(
            '%s/%s/%s%s',
            $client->uuid,
            $bucket->uuid,
            $objectUuid,
            $extension ? '.'.$extension : ''
        );
    }
}
