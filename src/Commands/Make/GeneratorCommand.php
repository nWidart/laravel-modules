<?php

namespace Nwidart\Modules\Commands\Make;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Nwidart\Modules\Exceptions\FileAlreadyExistException;
use Nwidart\Modules\Exceptions\ModuleNotFoundException;
use Nwidart\Modules\Generators\FileGenerator;
use Nwidart\Modules\Module;
use Nwidart\Modules\Support\GeneratorRun;
use Nwidart\Modules\Traits\InteractsWithModuleRepository;
use Nwidart\Modules\Traits\PathNamespace;
use Nwidart\Modules\Traits\PlansGeneratorRun;
use Symfony\Component\Console\Input\InputOption;

/**
 * @method string getModuleName() Provided by Traits\ModuleCommandTrait.
 */
abstract class GeneratorCommand extends Command
{
    use InteractsWithModuleRepository;
    use PathNamespace;
    use PlansGeneratorRun;

    /**
     * The name of 'name' argument.
     *
     * @var string
     */
    protected $argumentName = '';

    /**
     * Get template contents.
     *
     * @return string
     */
    abstract protected function getTemplateContents();

    /**
     * Get the destination file path.
     *
     * @return string
     */
    abstract protected function getDestinationFilePath();

    /**
     * Create a new generator command instance.
     *
     * Every generator accepts --force, --dry-run and --json. Commands that declare
     * their own option keep it; -f is added only when no other option uses it.
     */
    public function __construct()
    {
        parent::__construct();

        $definition = $this->getDefinition();

        if (! $definition->hasOption('force')) {
            $this->addOption(
                'force',
                $definition->hasShortcut('f') ? null : 'f',
                InputOption::VALUE_NONE,
                'Overwrite the file if it already exists',
            );
        }

        $this->addGeneratorRunOptions();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (($error = $this->validateNameArgument()) !== null) {
            $this->reportError($error);

            return E_ERROR;
        }

        if (($error = $this->validateModuleArgument()) !== null) {
            $this->reportError($error);

            return E_ERROR;
        }

        $path = str_replace('\\', '/', $this->getDestinationFilePath());

        if ($this->generatesClass() && ($conflict = $this->findCaseConflict($path)) !== null) {
            $this->reportError("{$conflict} already exists with a name that differs only in case. Rename or remove it before generating {$path}.");

            return E_ERROR;
        }

        $files = $this->laravel->make(Filesystem::class);

        // A dry run writes nothing, not even the folder.
        if (! GeneratorRun::current()?->isDryRun() && ! $files->isDirectory($dir = dirname($path))) {
            $files->makeDirectory($dir, 0777, true);
        }

        $contents = $this->getTemplateContents();

        try {
            $this->components->task("Generating file {$path}", function () use ($path, $contents): void {
                $overwriteFile = $this->hasOption('force') ? $this->option('force') : false;
                (new FileGenerator($path, $contents))->withFileOverwrite($overwriteFile)->generate();
            });
        } catch (FileAlreadyExistException $e) {
            $this->reportError("File : {$path} already exists.");

            return E_ERROR;
        }

        return 0;
    }

    /**
     * Reject an empty name, an absolute path, or a path with a "." or ".."
     * segment, also once whitespace, hyphens and underscores are removed from
     * the segment. Returns the error message, or null when valid.
     */
    protected function validateNameArgument(): ?string
    {
        if ($this->argumentName === '' || ! $this->hasArgument($this->argumentName)) {
            return null;
        }

        $name = $this->argument($this->argumentName);

        if (! is_string($name)) {
            return null;
        }

        if (trim($name) === '') {
            return "The {$this->argumentName} argument must not be empty.";
        }

        $normalized = str_replace('\\', '/', $name);

        $isAbsolute = str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized) === 1;

        // Generators pass the name through Str::studly(), which removes whitespace, hyphens
        // and underscores, so segments such as ". .", "._." or "-.-" become ".." or "." in the path.
        $segments = array_map(
            fn (string $segment): ?string => preg_replace('/[\s\-_]+/u', '', $segment),
            explode('/', $normalized),
        );

        if ($isAbsolute || in_array('..', $segments, true)) {
            return "The {$this->argumentName} [{$name}] must not be an absolute path or contain \"..\" segments.";
        }

        if (in_array('.', $segments, true)) {
            return "The {$this->argumentName} [{$name}] must not contain \".\" segments.";
        }

        return null;
    }

    /**
     * Check that the target module exists: the module argument, or without it the
     * module set with module:use. Returns the error message, or null when it exists.
     *
     * The repository still throws ModuleNotFoundException for programmatic callers;
     * this check turns a wrong or missing module into one error line instead.
     */
    protected function validateModuleArgument(): ?string
    {
        if (! $this->hasArgument('module')) {
            return null;
        }

        $name = $this->argument('module');

        if (! is_string($name) || $name === '') {
            try {
                $this->moduleRepository()->getUsedNow();
            } catch (ModuleNotFoundException) {
                return 'No module given, and no module is set with module:use. Pass the module name, or run php artisan module:use <module> first.';
            }

            return null;
        }

        if ($this->moduleRepository()->find($name) === null) {
            return "Module [{$name}] does not exist.";
        }

        return null;
    }

    /**
     * The name argument as a path of StudlyCase segments: "api/v2/payments" becomes
     * "Api/V2/Payments", and a backslash separates segments like a slash. The file path,
     * the class name and the namespace all come from it, so they agree.
     */
    protected function getClassPath(): string
    {
        return $this->studly_path(str_replace('\\', '/', (string) $this->argument($this->argumentName)));
    }

    /**
     * The folders of the name argument, in StudlyCase ("Api/V2" for "api/v2/payments"),
     * or an empty string for a name without folders.
     */
    protected function getClassFolder(): string
    {
        $path = $this->getClassPath();

        return str_contains($path, '/') ? Str::beforeLast($path, '/') : '';
    }

    /**
     * The class name in the folders of the name argument: "Api/V2/PaymentsController" for
     * "PaymentsController". Generators that add a suffix add it to the class name only, so a
     * folder such as "Controllers/" or "Services/" never changes the class or the path.
     */
    protected function withClassFolder(string $class): string
    {
        $folder = $this->getClassFolder();

        return $folder === '' ? $class : $folder.'/'.$class;
    }

    /**
     * Whether the file declares a class named by the name argument. Only then can two files whose
     * names differ only in case clash, since PHP class names ignore case, so only then does
     * handle() look for one. Views, config files and migrations keep the name as typed.
     */
    protected function generatesClass(): bool
    {
        return true;
    }

    /**
     * An existing file or folder on the destination path whose name differs from the generated
     * one only in case, or null. Before names were StudlyCased, "api/payments" wrote
     * "Api/payments.php": generating "Payments.php" next to it would declare the class twice on
     * a case-sensitive filesystem, and write into the old file on a case-insensitive one. The file
     * name is checked, and the folders that come from the name argument.
     */
    protected function findCaseConflict(string $path): ?string
    {
        $folder = $this->argumentName !== '' && $this->hasArgument($this->argumentName) ? $this->getClassFolder() : '';
        $levels = $folder === '' ? 0 : substr_count($folder, '/') + 1;

        for ($level = 0; $level <= $levels; $level++) {
            $dir = dirname($path);
            $name = basename($path);

            foreach (is_dir($dir) ? (scandir($dir) ?: []) : [] as $entry) {
                if ($entry !== $name && strcasecmp($entry, $name) === 0) {
                    $conflict = $dir.'/'.$entry;

                    // A dry run of module:make --force keeps the module it plans to delete first.
                    if (GeneratorRun::current()?->existsWhenWritten($conflict, true) ?? true) {
                        return $conflict;
                    }
                }
            }

            $path = $dir;
        }

        return null;
    }

    /**
     * Get class name.
     *
     * @return string
     */
    public function getClass()
    {
        return class_basename($this->getClassPath());
    }

    /**
     * Get default namespace.
     */
    public function getDefaultNamespace(): string
    {
        return '';
    }

    /**
     * Get class namespace.
     *
     * @param  Module  $module
     * @return string
     */
    public function getClassNamespace($module)
    {
        $folder = $this->getClassFolder();

        return $this->module_namespace($module->getStudlyName(), $this->getDefaultNamespace().($folder !== '' ? '\\'.$this->path_namespace($folder) : ''));
    }

    public function module(?string $name = null): Module
    {
        return $this->moduleRepository()->findOrFail($name ?? $this->getModuleName());
    }
}
