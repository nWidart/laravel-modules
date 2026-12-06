<?php

namespace Nwidart\Modules\Commands\Make;

use Illuminate\Support\Str;
use Nwidart\Modules\Support\Config\GenerateConfigReader;
use Nwidart\Modules\Support\Stub;
use Nwidart\Modules\Traits\ModuleCommandTrait;
use Nwidart\Modules\Traits\ResolvesInertiaFrontend;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class InertiaComponentMakeCommand extends GeneratorCommand
{
    use ModuleCommandTrait;
    use ResolvesInertiaFrontend;

    protected $argumentName = 'name';

    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'module:make-inertia-component';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new Inertia component for the specified module.';

    /**
     * Execute the console command.
     */
    #[\Override]
    public function handle(): int
    {
        if ($this->reportConflictingInertiaFrontends()) {
            return E_ERROR;
        }

        return parent::handle();
    }

    /**
     * Get the console command arguments.
     */
    #[\Override]
    protected function getArguments(): array
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the Inertia component.'],
            ['module', InputArgument::OPTIONAL, 'The name of module will be used.'],
        ];
    }

    /**
     * Get the console command options.
     */
    #[\Override]
    protected function getOptions(): array
    {
        return [
            ['vue', null, InputOption::VALUE_NONE, 'Create a Vue component (default)'],
            ['react', null, InputOption::VALUE_NONE, 'Create a React component'],
            ['svelte', null, InputOption::VALUE_NONE, 'Create a Svelte component'],
        ];
    }

    /**
     * Get template contents.
     */
    #[\Override]
    protected function getTemplateContents(): string
    {
        $module = $this->moduleRepository()->findOrFail($this->getModuleName());

        return (new Stub($this->getStubName(), [
            'STUDLY_NAME' => $module->getStudlyName(),
            'COMPONENT_NAME' => $this->getComponentName(),
        ]))->render();
    }

    /**
     * Get the destination file path.
     */
    #[\Override]
    protected function getDestinationFilePath(): string
    {
        $path = $this->moduleRepository()->getModulePath($this->getModuleName());
        $componentsPath = GenerateConfigReader::read('inertia-components')->getPath() ?? 'resources/js/Components';
        $subDirectory = $this->getSubDirectory();

        return $path.$componentsPath.'/'.($subDirectory ? $subDirectory.'/' : '').$this->getFileName();
    }

    /**
     * Get the file name (basename only, no directory).
     */
    private function getFileName(): string
    {
        $extension = match ($this->getInertiaFrontend()) {
            'react' => '.jsx',
            'svelte' => '.svelte',
            default => '.vue',
        };

        return Str::studly(basename(str_replace('\\', '/', $this->argument('name')))).$extension;
    }

    /**
     * Get the component name (basename only, no directory).
     */
    private function getComponentName(): string
    {
        return Str::studly(basename(str_replace('\\', '/', $this->argument('name'))));
    }

    /**
     * Get the subdirectory portion of the name, if any.
     */
    private function getSubDirectory(): string
    {
        $name = str_replace('\\', '/', $this->argument('name'));
        $dir = dirname($name);

        return $dir === '.' ? '' : $dir;
    }

    /**
     * Get the stub file name based on the options.
     */
    protected function getStubName(): string
    {
        return match ($this->getInertiaFrontend()) {
            'react' => '/inertia/component-react.stub',
            'svelte' => '/inertia/component-svelte.stub',
            default => '/inertia/component-vue.stub',
        };
    }

    /**
     * Get default namespace.
     */
    #[\Override]
    public function getDefaultNamespace(): string
    {
        return config('modules.paths.generator.inertia-components.namespace')
            ?? $this->strip_app_folder(config('modules.paths.generator.inertia-components.path', 'resources/js/Components'));
    }

    /**
     * The file is not a class named by the name argument.
     */
    #[\Override]
    protected function generatesClass(): bool
    {
        return false;
    }
}
