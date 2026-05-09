<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Support\Str;
use Illuminate\Console\Command;

class IssueStorageClientToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:issue-client-token
        {clientSlug : The API client slug}
        {--bucket=default : The bucket slug to create when missing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a storage API client token for local or development use';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $clientSlug = Str::slug((string) $this->argument('clientSlug'));
        $bucketSlug = Str::slug((string) $this->option('bucket'));

        $client = ApiClient::firstOrCreate(
            ['slug' => $clientSlug],
            [
                'name' => Str::of($clientSlug)->replace('-', ' ')->title()->toString(),
                'status' => 'active',
            ]
        );

        $bucket = $client->buckets()->firstOrCreate(
            ['slug' => $bucketSlug],
            [
                'name' => Str::of($bucketSlug)->replace('-', ' ')->title()->toString(),
                'visibility' => 'private',
                'status' => 'active',
            ]
        );

        $token = $client->createToken('storage-api-'.$clientSlug, [
            'bucket:read',
            'object:read',
            'object:write',
            'object:delete',
        ])->plainTextToken;

        $this->components->info('Storage API token created.');
        $this->line('Client: '.$client->slug);
        $this->line('Bucket: '.$bucket->slug);
        $this->line('Token: '.$token);

        return self::SUCCESS;
    }
}
