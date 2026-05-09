<?php

namespace App\Models;

use Database\Factories\StorageObjectFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StorageObject extends Model
{
    /** @use HasFactory<StorageObjectFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'storage_bucket_id',
        'api_client_id',
        'object_key',
        'original_filename',
        'stored_path',
        'disk',
        'mime_type',
        'extension',
        'size_bytes',
        'checksum_sha256',
        'visibility',
        'status',
        'metadata',
        'uploaded_at',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<ApiClient, $this>
     */
    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class);
    }

    /**
     * @return BelongsTo<StorageBucket, $this>
     */
    public function bucket(): BelongsTo
    {
        return $this->belongsTo(StorageBucket::class, 'storage_bucket_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'uploaded_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}
