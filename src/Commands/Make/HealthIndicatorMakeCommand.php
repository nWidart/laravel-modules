<?php

namespace Nwidart\Modules\Commands\Make;

use Illuminate\Support\Str;
use Nwidart\Modules\Support\Config\GenerateConfigReader;
use Nwidart\Modules\Support\Stub;
use Nwidart\Modules\Traits\ModuleCommandTrait;
use Symfony\Component\Console\Input\InputArgument;

class HealthIndicatorMakeCommand extends GeneratorCommand
{
    use ModuleCommandTrait;

    protected $argumentName = 'name';

    protected $name = 'module:make-health-indicator';

    protected $description = 'Create a new nwidart/laravel-actuator health indicator for the specified module.';

    #[\Override]
    public function handle(): int
    {
        if (parent::handle() === E_ERROR) {
            return E_ERROR;
        }

        $module = $this->module();
        $key = $this->getIndicatorKey();

        $this->components->info("Register it as [module:{$module->getLowerName()}:{$key}] in the \$healthIndicators property of the module service provider:");
        $this->line("  '{$key}' => \\{$this->getClassNamespace($module)}\\{$this->getClassNameWithoutNamespace()}::class,");
        $this->newLine();

        return 0;
    }

    #[\Override]
    public function getDestinationFilePath(): string
    {
        $path = $this->moduleRepository()->getModulePath($this->getModuleName());

        $filePath = GenerateConfigReader::read('health')->getPath() ?? config('modules.paths.app_folder').'Health';

        return $path.$filePath.'/'.$this->getClassPath().'.php';
    }

    /**
     * The file path, class name and namespace all come from getIndicatorName(), so a command
     * that extends this one can still place every indicator by overriding it.
     */
    #[\Override]
    protected function getClassPath(): string
    {
        return $this->getIndicatorName();
    }

    /**
     * The indicator's class path, such as "Api/V2/Payments" for "api/v2/payments".
     */
    protected function getIndicatorName(): string
    {
        return parent::getClassPath();
    }

    #[\Override]
    protected function getTemplateContents(): string
    {
        return (new Stub('/health-indicator.stub', [
            'CLASS_NAMESPACE' => $this->getClassNamespace($this->module()),
            'CLASS' => $this->getClassNameWithoutNamespace(),
        ]))->render();
    }

    #[\Override]
    protected function getArguments(): array
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the health indicator class.'],
            ['module', InputArgument::OPTIONAL, 'The name of module will be used.'],
        ];
    }

    #[\Override]
    public function getDefaultNamespace(): string
    {
        return config('modules.paths.generator.health.namespace')
            ?? $this->strip_app_folder(config('modules.paths.generator.health.path', 'Health'));
    }

    private function getClassNameWithoutNamespace(): string
    {
        return $this->getClass();
    }

    /**
     * The suggested indicator key: the class name without a "HealthIndicator" suffix, in camel case
     * like the actuator's own indicators (PaymentsHealthIndicator => payments).
     */
    private function getIndicatorKey(): string
    {
        $class = $this->getClassNameWithoutNamespace();

        return Str::camel(Str::replaceEnd('HealthIndicator', '', $class) ?: $class);
    }
}
