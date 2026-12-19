<?php

namespace Nwidart\Modules\Support;

use Illuminate\Container\Container;
use RuntimeException;

/**
 * A deployment snapshot of the ordered scan, before activation or provider checks.
 *
 * @internal
 *
 * @phpstan-type Entry array{path: string, attributes: array<string, mixed>|string}
 */
final class ModuleMetadataCache
{
    public function __construct(private string $path, private bool $enabled) {}

    /**
     * @param  array<int, string>  $paths
     * @return list<Entry>|null
     */
    public function read(array $paths): ?array
    {
        if (! $this->enabled || ! is_file($this->path)) {
            return null;
        }

        // A concurrent clear can remove the file between the existence check and open.
        $contents = @file_get_contents($this->path);
        if ($contents === false) {
            return null;
        }

        $payload = substr($contents, 32);
        if (substr($contents, 0, 32) !== hash('sha256', $payload, true)) {
            return null;
        }

        $data = @unserialize($payload, ['allowed_classes' => false]);
        if (($data['version'] ?? null) !== 1 || ($data['paths'] ?? null) !== $this->scanKey($paths)) {
            return null;
        }

        return $data['entries'];
    }

    /**
     * @param  array<int, string>  $paths
     * @param  list<Entry>  $entries
     */
    public function write(array $paths, array $entries): void
    {
        // A data file avoids stale PHP bytecode when Artisan replaces a web worker's cache.
        $payload = serialize(['version' => 1, 'paths' => $this->scanKey($paths), 'entries' => $entries]);
        $contents = hash('sha256', $payload, true).$payload;
        $temporary = $this->path.'.'.bin2hex(random_bytes(12));

        try {
            if (file_put_contents($temporary, $contents) !== strlen($contents) || ! rename($temporary, $this->path)) {
                throw new RuntimeException("Cannot write module metadata to {$this->path}.");
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    /**
     * Relative patterns can resolve differently in Artisan and the public directory.
     *
     * @param  array<int, string>  $paths
     * @return array{array<int, string>, string|false|null}
     */
    private function scanKey(array $paths): array
    {
        foreach ($paths as $path) {
            if (! str_starts_with($path, '/') && ! (DIRECTORY_SEPARATOR === '\\' && preg_match('~^[A-Za-z]:[\\\\/]~', $path))) {
                return [$paths, getcwd()];
            }
        }

        return [$paths, null];
    }

    public function clear(): void
    {
        if (is_file($this->path) && ! @unlink($this->path) && is_file($this->path)) {
            throw new RuntimeException("Cannot clear module metadata at {$this->path}.");
        }
    }

    public static function invalidate(): void
    {
        $app = Container::getInstance();
        if ($app->bound(self::class)) {
            $app->make(self::class)->clear();
        }
    }
}
