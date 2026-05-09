<?php

namespace App\Models;

use Database\Factories\ApiClientFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class ApiClient extends Model
{
    /** @use HasFactory<ApiClientFactory> */
    use HasApiTokens, HasFactory, HasUlids;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return HasMany<StorageBucket, $this>
     */
    public function buckets(): HasMany
    {
        return $this->hasMany(StorageBucket::class);
    }

    /**
     * @return HasMany<StorageObject, $this>
     */
    public function objects(): HasMany
    {
        return $this->hasMany(StorageObject::class);
    }
}
