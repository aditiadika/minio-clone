# Execute Phase 1: Core Storage API

## Summary
Implement Phase 1 in Laravel 12: third-party apps use Sanctum Bearer tokens, upload files to Storage App, receive object metadata plus temporary Laravel signed download URL, and can fetch metadata, generate a new temporary URL, download, or delete objects.

## Implementation Changes
- Run `php artisan install:api --no-interaction` to install Sanctum and create `routes/api.php`.
- Add Sanctum token support to a new `ApiClient` model using `HasApiTokens`; tokens are attached to `api_clients`, not normal users.
- Add migrations/models/factories for:
  - `api_clients`
  - `storage_buckets`
  - `storage_objects`
  - `storage_access_logs`
- Add a `storage_api` filesystem disk in `config/filesystems.php`, rooted at `env('STORAGE_API_ROOT', storage_path('app/storage-api'))`.
- Add API routes under `/api/v1`:
  - `POST /buckets/{bucket}/objects`
  - `GET /objects/{object}`
  - `POST /objects/{object}/temporary-url`
  - `GET /objects/{object}/download`
  - `DELETE /objects/{object}`
- Add controllers/form requests/resources/services for upload, metadata response, signed URL generation, file streaming, and soft delete.
- Add one setup command for local/dev use:
  - `php artisan storage:issue-client-token {clientSlug} --bucket=default`
  - Command creates the client/bucket if missing and prints a one-time Bearer token.

## Behavior Details
- Upload request accepts:
  - `file`: required uploaded file
  - `key`: optional object key; if omitted, generate one from ULID + original extension
  - `metadata`: optional JSON object
- Stored path must be internal and not based directly on user input:
  - `{client_uuid}/{bucket_uuid}/{object_uuid}.{extension}`
- Upload response returns:
  - `object_id`
  - `bucket`
  - `key`
  - `original_filename`
  - `mime_type`
  - `size_bytes`
  - `checksum_sha256`
  - `download_url`
  - `download_url_expires_at`
- Temporary URL uses Laravel `URL::temporarySignedRoute`, default expiry 15 minutes.
- Signed download route uses `signed` middleware and does not require Bearer token.
- Delete marks metadata as deleted and removes the file from `storage_api` disk for Phase 1.
- Each upload, metadata read, temporary URL generation, download, and delete writes a `storage_access_logs` row.

## Database Design
- `api_clients`: `id`, `uuid`, `name`, `slug`, `description`, `status`, timestamps.
- `storage_buckets`: `id`, `uuid`, `api_client_id`, `name`, `slug`, `visibility`, `status`, timestamps.
- `storage_objects`: `id`, `uuid`, `storage_bucket_id`, `api_client_id`, `object_key`, `original_filename`, `stored_path`, `disk`, `mime_type`, `extension`, `size_bytes`, `checksum_sha256`, `visibility`, `status`, `metadata`, `uploaded_at`, `deleted_at`, timestamps.
- `storage_access_logs`: `id`, `uuid`, `api_client_id`, `storage_bucket_id`, `storage_object_id`, `action`, `ip_address`, `user_agent`, `status_code`, `message`, `created_at`.

## Test Plan
- Feature test: issue/use API client token.
- Feature test: upload stores file and metadata.
- Feature test: upload response includes temporary signed URL.
- Feature test: metadata endpoint returns object data for owner client.
- Feature test: generate temporary URL for existing object.
- Feature test: signed URL downloads without Bearer token.
- Feature test: delete removes/deactivates object and blocks later metadata/download access.
- Feature test: invalid token is rejected.
- Feature test: App A token cannot access App B object.
- Run `vendor/bin/pint --dirty --format agent`.
- Run the Phase 1 feature test file with `php artisan test --compact tests/Feature/StorageApiTest.php`.

## Assumptions
- No S3/MinIO protocol is used.
- Phase 1 keeps quota/rate-limit/advanced abilities minimal; those remain Phase 2.
- API clients store `object_id` or `bucket + key`; temporary URLs are cacheable but not permanent data.
- Project remains SQLite-compatible for local tests.
