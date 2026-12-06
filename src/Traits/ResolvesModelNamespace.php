<?php

namespace Nwidart\Modules\Traits;

use Nwidart\Modules\Support\Config\GenerateConfigReader;

/**
 * For generators that refer to a model by the name argument, such as the factory and observer
 * generators: "Admin/Post" refers to the model module:make-model writes for "Admin/Post".
 */
trait ResolvesModelNamespace
{
    /**
     * The namespace of the model, with the folders of the name argument.
     *
     * A configured model namespace (paths.generator.model.namespace) is used as module:make-model
     * declares it. Otherwise it is the model path without the app folder, in the path's own
     * casing: PSR-4 builds the file path from the class name as written, so a model in
     * "app/domain/Models" must be referred to as "domain\Models" on a case-sensitive filesystem.
     * PHP compares class names without case, so it is still the class the model file declares.
     */
    public function getModelNamespace(): string
    {
        $module = $this->module()->getStudlyName();
        $configured = config('modules.paths.generator.model.namespace');

        if ($configured !== null) {
            $namespace = $this->module_namespace($module, (string) $configured);
        } else {
            $path = trim(str_replace('/', '\\', $this->strip_app_folder((string) GenerateConfigReader::read('model')->getPath())), '\\');
            $namespace = $this->module_namespace($module).($path !== '' ? '\\'.$path : '');
        }

        $folder = $this->getClassFolder();

        return $namespace.($folder !== '' ? '\\'.$this->path_namespace($folder) : '');
    }
}
