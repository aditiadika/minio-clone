<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('storage_objects', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->foreignId('storage_bucket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();
            $table->string('object_key');
            $table->string('original_filename');
            $table->string('stored_path')->unique();
            $table->string('disk')->default('storage_api');
            $table->string('mime_type')->nullable()->index();
            $table->string('extension')->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum_sha256', 64);
            $table->string('visibility')->default('private');
            $table->string('status')->default('active')->index();
            $table->json('metadata')->nullable();
            $table->timestamp('uploaded_at')->nullable()->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['storage_bucket_id', 'object_key']);
            $table->index('api_client_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storage_objects');
    }
};
