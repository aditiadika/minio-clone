<?php

namespace App\Models;

use Database\Factories\StorageAccessLogFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageAccessLog extends Model
{
    /** @use HasFactory<StorageAccessLogFactory> */
    use HasFactory, HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'api_client_id',
        'storage_bucket_id',
        'storage_object_id',
        'action',
        'ip_address',
        'user_agent',
        'status_code',
        'message',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return BelongsTo<ApiClient, $this>
     */
    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class);
    }

    /**
     * @return BelongsTo<StorageObject, $this>
     */
    public function object(): BelongsTo
    {
        return $this->belongsTo(StorageObject::class, 'storage_object_id');
    }
}
