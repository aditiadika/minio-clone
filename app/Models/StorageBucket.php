<?php

namespace App\Models;

use Database\Factories\StorageBucketFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageBucket extends Model
{
    /** @use HasFactory<StorageBucketFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'api_client_id',
        'name',
        'slug',
        'visibility',
        'status',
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
     * @return HasMany<StorageObject, $this>
     */
    public function objects(): HasMany
    {
        return $this->hasMany(StorageObject::class);
    }
}
