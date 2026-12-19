<?php

namespace Nwidart\Modules\Commands\Actions;

use Illuminate\Console\Command;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\FileRepository;
use Nwidart\Modules\Support\ModuleMetadataCache;

class CacheMetadataCommand extends Command
{
    protected $signature = 'module:cache {--clear : Remove the module metadata cache}';

    protected $description = 'Cache module.json paths and metadata for web requests';

    public function handle(RepositoryInterface $repository, ModuleMetadataCache $cache): int
    {
        if ($this->option('clear')) {
            $cache->clear();
            $this->components->info('Module metadata cache cleared.');

            return self::SUCCESS;
        }

        if (! $repository instanceof FileRepository) {
            $this->components->error('Caching metadata requires a file repository.');

            return self::FAILURE;
        }

        $repository->cacheMetadata($cache);
        $this->components->info('Module metadata cached.');

        return self::SUCCESS;
    }
}
