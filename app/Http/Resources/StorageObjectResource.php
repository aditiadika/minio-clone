<?php

namespace App\Http\Resources;

use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StorageObjectResource extends JsonResource
{
    public function __construct($resource, private readonly ?string $downloadUrl = null, private readonly ?DateTimeInterface $downloadUrlExpiresAt = null)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'object_id' => $this->uuid,
            'bucket' => $this->bucket?->slug,
            'key' => $this->object_key,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size_bytes' => $this->size_bytes,
            'checksum_sha256' => $this->checksum_sha256,
            'visibility' => $this->visibility,
            'status' => $this->status,
            'metadata' => $this->metadata,
            'uploaded_at' => $this->uploaded_at?->toISOString(),
            'download_url' => $this->downloadUrl,
            'download_url_expires_at' => $this->downloadUrlExpiresAt?->format(DateTimeInterface::ATOM),
        ];
    }
}
