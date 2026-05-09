# PRD Storage App per Phase

## Summary
Create `prd.md` di root project berisi PRD Storage App Laravel secara bertahap. Fokus utama: aplikasi A/B/C bisa upload file ke Storage App, menerima metadata dan temporary signed URL, lalu menyimpan `object_id`/`key` sebagai referensi permanen. Storage tidak memakai S3/MinIO protocol.

## Phase 1: Core Storage API
- Setup API v1 dan Laravel Sanctum untuk API key third-party.
- Buat model dan migration:
  - `api_clients`
  - `storage_buckets`
  - `storage_objects`
  - `storage_access_logs`
- Endpoint:
  - `POST /api/v1/buckets/{bucket}/objects`
  - `GET /api/v1/objects/{object}`
  - `POST /api/v1/objects/{object}/temporary-url`
  - `GET /api/v1/objects/{object}/download`
  - `DELETE /api/v1/objects/{object}`
- Upload menyimpan file ke Laravel filesystem.
- Response upload mengembalikan `object_id`, `bucket`, `key`, metadata, `download_url`, dan `download_url_expires_at`.
- Aplikasi client menyimpan `object_id` atau `bucket + key`, bukan URL sebagai data utama.

## Phase 2: Security, Isolation, and Quota
- Tambahkan token abilities:
  - `bucket:read`
  - `object:read`
  - `object:write`
  - `object:delete`
- Pastikan App A tidak bisa akses bucket/object App B.
- Tambahkan validasi object key agar tidak ada path traversal.
- Tambahkan limit ukuran file per bucket/client.
- Tambahkan quota `quota_bytes` per client.
- Tambahkan rate limit per API client.
- Signed download URL punya expiry default, misalnya 15 menit.

## Phase 3: Database Finalization
- `api_clients`:
  - `id`, `uuid`, `name`, `slug`, `description`, `status`, `quota_bytes`, `rate_limit_per_minute`, timestamps.
- `storage_buckets`:
  - `id`, `uuid`, `api_client_id`, `name`, `slug`, `visibility`, `max_file_size_bytes`, `allowed_mime_types`, `status`, timestamps.
- `storage_objects`:
  - `id`, `uuid`, `storage_bucket_id`, `api_client_id`, `object_key`, `original_filename`, `stored_path`, `disk`, `mime_type`, `extension`, `size_bytes`, `checksum_sha256`, `visibility`, `status`, `metadata`, `uploaded_at`, `deleted_at`, timestamps.
- `storage_access_logs`:
  - `id`, `uuid`, `api_client_id`, `storage_bucket_id`, `storage_object_id`, `action`, `ip_address`, `user_agent`, `status_code`, `message`, `created_at`.
- `storage_usage_snapshots`:
  - `id`, `api_client_id`, `storage_bucket_id`, `object_count`, `total_bytes`, `snapshot_date`, timestamps.

## Phase 4: Admin UI
- Install dan setup Filament Admin.
- Admin dapat mengelola:
  - API clients
  - API key/token create, revoke, rotate
  - buckets
  - storage objects/images
  - quota dan usage
  - access logs
- Object/image page:
  - table dengan filter client, bucket, MIME type, status, date range
  - image thumbnail preview
  - detail metadata
  - action generate temporary URL
  - action delete/disable object
  - audit log per object
- Spatie Permission hanya dipakai jika role admin lebih kompleks.

## Phase 5: Scale and Operations
- Pindahkan database production ke MySQL/PostgreSQL, bukan SQLite.
- Jika butuh horizontal scaling, gunakan shared filesystem seperti NFS/CephFS/GlusterFS.
- Jalankan queue untuk:
  - cleanup deleted files
  - checksum besar
  - usage snapshot
  - audit processing
- Tambahkan monitoring:
  - total storage usage
  - upload/download count
  - failed request count
  - quota exceeded count
  - signed URL generation count

## Test Plan
- Phase 1: upload, metadata, temporary URL, download, delete.
- Phase 2: invalid token, missing ability, cross-client access denial, quota exceeded, expired signed URL.
- Phase 3: migration indexes, unique bucket slug per client, unique object key per bucket.
- Phase 4: admin can view clients, buckets, objects, previews, logs.
- Phase 5: queue jobs, usage snapshot, cleanup behavior.

## Assumptions
- `prd.md` ditulis dalam Bahasa Indonesia.
- Tidak memakai S3 atau MinIO-compatible protocol.
- Temporary URL memakai Laravel signed route.
- Third-party apps tidak login; mereka memakai API key.
- Admin UI memakai Filament.
