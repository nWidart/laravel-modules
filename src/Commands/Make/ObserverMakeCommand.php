<?php

namespace Nwidart\Modules\Commands\Make;

use Illuminate\Support\Str;
use Nwidart\Modules\Support\Config\GenerateConfigReader;
use Nwidart\Modules\Support\Stub;
use Nwidart\Modules\Traits\ModuleCommandTrait;
use Symfony\Component\Console\Input\InputArgument;

class ObserverMakeCommand extends GeneratorCommand
{
    use ModuleCommandTrait;

    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'module:make-observer';

    /**
     * The name of argument name.
     *
     * @var string
     */
    protected $argumentName = 'name';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new observer for the specified module.';

    /**
     * Get the console command arguments.
     *
     * @return array<int, array<int, mixed>>
     */
    #[\Override]
    protected function getArguments()
    {
        return [
            ['name', InputArgument::REQUIRED, 'The observer name will be created.'],
            ['module', InputArgument::OPTIONAL, 'The name of module will be used.'],
        ];
    }

    /**
     * @return mixed
     */
    #[\Override]
    protected function getTemplateContents()
    {
        $module = $this->moduleRepository()->findOrFail($this->getModuleName());

        return (new Stub('/observer.stub', [
            'NAMESPACE' => $this->getClassNamespace($module),
            'NAME' => $this->getModelName(),
            'MODEL_NAMESPACE' => $this->getModelNamespace(),
            'NAME_VARIABLE' => $this->getModelVariable(),
        ]))->render();
    }

    /**
     * Get model namespace: the namespace module:make-model uses (the model generator's
     * configured namespace, else its path), with the folders of the name argument.
     */
    public function getModelNamespace(): string
    {
        $folder = $this->getClassFolder();

        return $this->module_namespace(
            $this->module()->getStudlyName(),
            GenerateConfigReader::read('model')->getNamespace().($folder !== '' ? '\\'.$this->path_namespace($folder) : '')
        );
    }

    /**
     * The model's class name, without its folders.
     */
    private function getModelName(): string
    {
        return $this->getClass();
    }

    /**
     * The model's class name in lower case, as the event methods' parameter. A model named
     * "This" gets $model instead, since $this cannot be a parameter.
     */
    private function getModelVariable(): string
    {
        $name = Str::lower($this->getModelName());

        return $name === 'this' ? '$model' : '$'.$name;
    }

    /**
     * @return mixed
     */
    #[\Override]
    protected function getDestinationFilePath()
    {
        $path = $this->moduleRepository()->getModulePath($this->getModuleName());

        $observerPath = GenerateConfigReader::read('observer');

        return $path.$observerPath->getPath().'/'.$this->getFileName();
    }

    /**
     * @return string
     */
    private function getFileName()
    {
        return $this->getClassPath().'Observer.php';
    }

    #[\Override]
    public function handle(): int
    {
        $this->components->info('Creating observer...');

        return parent::handle();
    }

    /**
     * Get default namespace.
     */
    #[\Override]
    public function getDefaultNamespace(): string
    {

        $path = config('modules.paths.generator.observer.path', 'Observers'); // 'app/Observers'
        $appFolder = config('modules.paths.app_folder', 'app/');

        if (str_starts_with($path, $appFolder)) {
            $path = substr($path, strlen($appFolder)); // 'Observers'
        }

        return trim(str_replace('/', '\\', $path), '\\'); // 'Observers'
    }
}
