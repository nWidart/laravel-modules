<?php

namespace Nwidart\Modules;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use Laravel\Lumen\Application;
use Nwidart\Modules\Constants\ModuleEvent;
use Nwidart\Modules\Contracts\ActivatorInterface;

abstract class Module
{
    use Macroable;

    /**
     * The application instance. The constructor accepts any Container for
     * backwards compatibility, but the module calls application methods on it.
     * The Lumen application type is kept for the deprecated Lumen support, which will be removed in v14.
     *
     * @var (Container&\Illuminate\Contracts\Foundation\Application)|(Container&Application)
     */
    protected $app;

    /**
     * The module name.
     */
    protected string $name;

    /**
     * The module path.
     */
    protected string $path;

    /**
     * Array of cached Json objects, keyed by filename
     *
     * @var array<string, Json>
     */
    protected array $moduleJson = [];

    /**
     * Filesystem
     */
    private Filesystem $files;

    /**
     * ActivatorInterface
     */
    private ActivatorInterface $activator;

    /**
     * The constructor.
     *
     * @param  (Container&\Illuminate\Contracts\Foundation\Application)|(Container&Application)  $app
     */
    public function __construct(Container $app, string $name, string $path)
    {
        $this->name = $name;
        $this->path = $path;
        $this->files = $app->make(Filesystem::class);
        $this->activator = $app->make(ActivatorInterface::class);
        $this->app = $app;
    }

    /**
     * Returns an array of assets
     *
     * @return array<int, mixed> The src of each entrypoint in the Vite build manifest.
     */
    public static function getAssets(): array
    {
        $paths = [];

        if (file_exists(public_path('build/manifest.json'))) {
            $files = json_decode(file_get_contents(public_path('build/manifest.json')), true);

            if (is_array($files)) {
                foreach ($files as $file) {
                    // Ignore files which aren't entrypoints.
                    if (empty($file['isEntry'])) {
                        continue;
                    }

                    if (isset($file['src'])) {
                        $paths[] = $file['src'];
                    }
                }
            }
        }

        return $paths;
    }

    /**
     * Get name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get name in lower case.
     */
    public function getLowerName(): string
    {
        return strtolower($this->name);
    }

    /**
     * Get name in studly case.
     */
    public function getStudlyName(): string
    {
        return Str::studly($this->name);
    }

    /**
     * Get name in kebab case.
     */
    public function getKebabName(): string
    {
        return Str::kebab($this->name);
    }

    /**
     * Get name in snake case.
     */
    public function getSnakeName(): string
    {
        return Str::snake($this->name);
    }

    /**
     * Get description, or an empty string when module.json has none.
     */
    public function getDescription(): string
    {
        return (string) ($this->get('description') ?? '');
    }

    /**
     * Get priority, or '0' when module.json has none (the default ModuleManifest also sorts by).
     */
    public function getPriority(): string
    {
        return (string) ($this->get('priority') ?? 0);
    }

    /**
     * Get the language the module is written in, in lower case, or 'php' when module.json has none.
     */
    public function getLanguage(): string
    {
        return self::parseLanguage($this->get('language'));
    }

    /**
     * Determine whether the module is written in PHP, so the package loads it.
     */
    public function isPhp(): bool
    {
        return $this->getLanguage() === 'php';
    }

    /**
     * Read the 'language' value of a module.json file.
     *
     * @internal
     */
    public static function parseLanguage(mixed $language): string
    {
        return is_string($language) && trim($language) !== '' ? strtolower(trim($language)) : 'php';
    }

    /**
     * Get the URL prefix the module owns, without surrounding slashes, or null when module.json has none.
     */
    public function getRoutePrefix(): ?string
    {
        $routes = $this->get('routes');
        $prefix = is_array($routes) ? ($routes['prefix'] ?? null) : null;

        return is_string($prefix) && trim($prefix, '/ ') !== '' ? trim($prefix, '/ ') : null;
    }

    /**
     * Get path.
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Get app path.
     */
    public function getAppPath(): string
    {
        $app_path = rtrim($this->getExtraPath(config('modules.paths.app_folder', '')), '/');

        return is_dir($app_path) ? $app_path : $this->getPath();
    }

    /**
     * Set path.
     */
    public function setPath(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    /**
     * Bootstrap the application events.
     *
     * @deprecated The package no longer calls this method: enabled modules are loaded through
     *             ModuleManifest, and each module's ModuleServiceProvider registers its translations.
     *             Will be removed in v14.
     */
    public function boot(): void
    {
        if (config('modules.register.translations', true) === true) {
            $this->registerTranslation();
        }

        if ($this->isLoadFilesOnBoot()) {
            $this->registerFiles();
        }

        $this->fireEvent(ModuleEvent::BOOT);
    }

    /**
     * Register module's translation.
     *
     * @deprecated Only called by the deprecated Module::boot(). Load translations in the module's
     *             ModuleServiceProvider::registerTranslations(), or enable modules.auto-discover.translations.
     *             Will be removed in v14.
     */
    protected function registerTranslation(): void
    {
        $lowerName = $this->getLowerName();

        $langPath = $this->getPath().'/Resources/lang';

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $lowerName);
        }
    }

    /**
     * Get json contents from the cache, setting as needed.
     */
    public function json(?string $file = null): Json
    {
        if ($file === null) {
            $file = 'module.json';
        }

        return Arr::get($this->moduleJson, $file, fn () => $this->moduleJson[$file] = new Json($this->getPath().'/'.$file, $this->files));
    }

    /**
     * Cache an already decoded json file, so json() does not read it again.
     */
    public function setJson(Json $json, string $file = 'module.json'): static
    {
        $this->moduleJson[$file] = $json;

        return $this;
    }

    /**
     * Get a specific data from json file by given the key.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->json()->get($key, $default);
    }

    /**
     * Get a specific data from composer.json file by given the key.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function getComposerAttr(string $key, $default = null)
    {
        return $this->json('composer.json')->get($key, $default);
    }

    /**
     * Register the module.
     *
     * @deprecated The package no longer calls this method: module providers and files are loaded
     *             by the package service provider through ModuleManifest. Will be removed in v14.
     */
    public function register(): void
    {
        $this->registerAliases();

        $this->registerProviders();

        if ($this->isLoadFilesOnBoot() === false) {
            $this->registerFiles();
        }

        $this->fireEvent(ModuleEvent::REGISTER);
    }

    /**
     * fire the module event.
     */
    public function fireEvent(string $event): void
    {
        $this->app->make(Dispatcher::class)->dispatch(sprintf('modules.%s.%s', $this->getLowerName(), $event), [$this]);
    }

    /**
     * Register the aliases from this module.
     */
    abstract public function registerAliases(): void;

    /**
     * Register the service providers from this module.
     */
    abstract public function registerProviders(): void;

    /**
     * Get the path to the cached *_module.php file.
     */
    abstract public function getCachedServicesPath(): string;

    /**
     * Register the files from this module.
     */
    protected function registerFiles(): void
    {
        foreach ($this->get('files', []) as $file) {
            include $this->path.'/'.$file;
        }
    }

    /**
     * Handle call __toString.
     */
    #[\Override]
    public function __toString(): string
    {
        return $this->getStudlyName();
    }

    /**
     * Determine whether the given status same with the current module status.
     */
    public function isStatus(bool $status): bool
    {
        return $this->activator->hasStatus($this, $status);
    }

    /**
     * Determine whether the current module activated.
     */
    public function isEnabled(): bool
    {
        return $this->activator->hasStatus($this, true);
    }

    /**
     *  Determine whether the current module not disabled.
     */
    public function isDisabled(): bool
    {
        return ! $this->isEnabled();
    }

    /**
     * Set active state for current module.
     */
    public function setActive(bool $active): void
    {
        $this->activator->setActive($this, $active);
    }

    /**
     * Disable the current module.
     */
    public function disable(): void
    {
        $this->fireEvent(ModuleEvent::DISABLING);

        $this->activator->disable($this);

        $this->fireEvent(ModuleEvent::DISABLED);
    }

    /**
     * Enable the current module.
     */
    public function enable(): void
    {
        $this->fireEvent(ModuleEvent::ENABLING);

        $this->activator->enable($this);

        $this->fireEvent(ModuleEvent::ENABLED);
    }

    /**
     * Delete the current module.
     */
    public function delete(): bool
    {
        $this->fireEvent(ModuleEvent::DELETING);

        $this->activator->delete($this);

        $result = $this->json()->getFilesystem()->deleteDirectory($this->getPath());

        $this->fireEvent(ModuleEvent::DELETED);

        return $result;
    }

    /**
     * Get extra path.
     */
    public function getExtraPath(?string $path): string
    {
        return $this->getPath().($path ? '/'.$path : '');
    }

    /**
     * Check can load files of module on boot method.
     *
     * @deprecated Only called by the deprecated Module::boot() and Module::register(). Module files are
     *             loaded by ModuleManifest::registerFiles(). Will be removed in v14.
     */
    protected function isLoadFilesOnBoot(): bool
    {
        return config('modules.register.files', 'register') === 'boot' &&
            // force register method if option == boot && app is AsgardCms
            ! class_exists('\Modules\Core\Foundation\AsgardCms');
    }

    /**
     * Register a translation file namespace.
     */
    private function loadTranslationsFrom(string $path, string $namespace): void
    {
        // Use afterResolving to ensure translations are registered when translator becomes available
        $this->app->afterResolving('translator', function ($translator) use ($path, $namespace) {
            $translator->addNamespace($namespace, $path);
        });
    }
}
