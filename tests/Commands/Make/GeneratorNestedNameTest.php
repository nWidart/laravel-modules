<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Nwidart\Modules\Commands\Make\GeneratorCommand;
use Nwidart\Modules\Commands\Make\HealthIndicatorMakeCommand;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Providers\ConsoleServiceProvider;
use Nwidart\Modules\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Every generator that writes a class named by its argument must put it where the module's
 * PSR-4 autoloading looks for it, also for a name with folders.
 */
class GeneratorNestedNameTest extends BaseTestCase
{
    /**
     * Generators whose argument does not name a class.
     */
    private const NOT_CLASS_NAMES = [
        'module:make-component-view',
        'module:make-config',
        'module:make-inertia-component',
        'module:make-inertia-page',
        'module:make-migration',
        'module:make-view',
    ];

    /**
     * @var Filesystem
     */
    private $finder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finder = $this->app['files'];
        $this->createModule();
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    /**
     * The name, and the folders the generated namespace must end with.
     *
     * @return array<string, array{string, string}>
     */
    public static function nestedNames(): array
    {
        return [
            'lowercase folders' => ['api/v2/Payments', 'Api\\V2'],
            'folder named like the class' => ['Payments/Payments', 'Payments'],
            'backslash separators' => ['api\\v2\\payments', 'Api\\V2'],
        ];
    }

    #[DataProvider('nestedNames')]
    public function test_every_class_generator_writes_the_class_where_psr4_autoloading_finds_it(string $name, string $folders): void
    {
        $psr4 = $this->psr4Map();
        $generated = 0;

        foreach ($this->classGenerators() as $command => $argument) {
            $before = $this->moduleFiles();

            $code = $this->artisan($command, [$argument => $name, 'module' => 'Blog']);

            $this->assertSame(0, $code, "{$command} {$name}: ".Artisan::output());

            foreach (array_diff($this->moduleFiles(), $before) as $file) {
                $class = $this->declaredClass($file);

                if ($class === null) {
                    continue;
                }

                $this->assertSame($this->psr4Path($psr4, $class), $file, "{$command} {$name} declares {$class}");
                // A generator that dropped the folders from both the path and the namespace would still pass the PSR-4 check.
                $this->assertStringEndsWith('\\'.$folders, Str::beforeLast($class, '\\'), "{$command} {$name} keeps the folders");
                $generated++;
            }
        }

        $this->assertGreaterThanOrEqual(count($this->classGenerators()), $generated);
    }

    public function test_a_nested_factory_and_observer_refer_to_the_model_in_its_folder(): void
    {
        $this->artisan('module:make-factory', ['name' => 'api/v2/Payment', 'module' => 'Blog']);
        $this->artisan('module:make-observer', ['name' => 'api/v2/Payment', 'module' => 'Blog']);

        $factory = $this->finder->get($this->getModuleBasePath().'/database/factories/Api/V2/PaymentFactory.php');
        $observer = $this->finder->get($this->getModuleAppPath().'/Observers/Api/V2/PaymentObserver.php');

        $this->assertStringContainsString('class PaymentFactory extends Factory', $factory);
        $this->assertStringContainsString('protected $model = \Modules\Blog\Models\Api\V2\Payment::class;', $factory);
        $this->assertStringContainsString('class PaymentObserver', $observer);
        $this->assertStringContainsString('use Modules\Blog\Models\Api\V2\Payment;', $observer);
        $this->assertStringContainsString('public function created(Payment $payment): void {}', $observer);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function modelLayouts(): array
    {
        return [
            'configured model namespace' => [['modules.paths.generator.model.namespace' => 'Domain\\Models']],
            'models in the app folder' => [['modules.paths.generator.model.path' => 'app']],
            'path and namespace that differ' => [['modules.paths.generator.model.path' => 'app/Domain/Models', 'modules.paths.generator.model.namespace' => 'Models']],
        ];
    }

    /**
     * @param  array<string, string>  $config
     */
    #[DataProvider('modelLayouts')]
    public function test_a_factory_and_observer_refer_to_the_class_the_model_generator_declares(array $config): void
    {
        config($config);

        $this->artisan('module:make-model', ['model' => 'Admin/Post', 'module' => 'Blog']);
        $this->artisan('module:make-factory', ['name' => 'Admin/Post', 'module' => 'Blog']);
        $this->artisan('module:make-observer', ['name' => 'Admin/Post', 'module' => 'Blog']);

        $model = $this->declaredClass($this->getModuleBasePath().'/'.config('modules.paths.generator.model.path').'/Admin/Post.php');
        $factory = $this->finder->get($this->getModuleBasePath().'/database/factories/Admin/PostFactory.php');
        $observer = $this->finder->get($this->getModuleAppPath().'/Observers/Admin/PostObserver.php');

        $this->assertStringContainsString("protected \$model = \\{$model}::class;", $factory);
        $this->assertStringContainsString("use {$model};", $observer);
    }

    public function test_a_factory_and_observer_refer_to_a_model_in_a_lower_case_folder_as_psr4_loads_it(): void
    {
        config(['modules.paths.generator.model.path' => 'app/domain/Models']);

        $this->artisan('module:make-model', ['model' => 'Admin/Post', 'module' => 'Blog']);
        $this->artisan('module:make-factory', ['name' => 'Admin/Post', 'module' => 'Blog']);
        $this->artisan('module:make-observer', ['name' => 'Admin/Post', 'module' => 'Blog']);

        $model = $this->getModuleAppPath().'/domain/Models/Admin/Post.php';
        $factory = $this->finder->get($this->getModuleBasePath().'/database/factories/Admin/PostFactory.php');
        $observer = $this->finder->get($this->getModuleAppPath().'/Observers/Admin/PostObserver.php');

        $this->assertSame(1, preg_match('/protected \$model = \\\\(\S+)::class;/', $factory, $fromFactory), $factory);
        $this->assertSame(1, preg_match('/^use (\S+\\\\Post);$/m', $observer, $fromObserver), $observer);

        foreach ([$fromFactory[1], $fromObserver[1]] as $class) {
            // PSR-4 builds the path from the name as written, so it must keep the folder's casing.
            $this->assertSame($model, $this->psr4Path($this->psr4Map(), $class));
            // PHP compares class names without case, so this is the class the model file declares.
            $this->assertSame(0, strcasecmp($class, (string) $this->declaredClass($model)));
        }
    }

    /**
     * The command, its arguments, and the file it must write, relative to the module.
     *
     * @return array<string, array{string, array<string, string|bool>, string}>
     */
    public static function suffixedNames(): array
    {
        return [
            'class suffix after a folder holding the type' => ['module:make-class', ['name' => 'AdminServices/Invoice', '--type' => 'service', '--suffix' => true], 'app/Services/AdminServices/InvoiceService.php'],
            'class suffix after a folder named like the type' => ['module:make-class', ['name' => 'Services/Invoice', '--type' => 'service', '--suffix' => true], 'app/Services/Services/InvoiceService.php'],
            'class suffix leaving a lower-case name' => ['module:make-class', ['name' => 'Admin/Serviceinvoice', '--type' => 'service', '--suffix' => true], 'app/Services/Admin/InvoiceService.php'],
            'controller in a Controllers folder' => ['module:make-controller', ['controller' => 'Controllers/Match'], 'app/Http/Controllers/Controllers/MatchController.php'],
            'master seeder in a folder holding Seeder' => ['module:make-seed', ['name' => 'AdminSeeders/Blog', '--master' => true], 'database/seeders/AdminSeeders/BlogDatabaseSeeder.php'],
            'master seeder with a trailing slash' => ['module:make-seed', ['name' => 'Admin/Post/', '--master' => true], 'database/seeders/Admin/PostDatabaseSeeder.php'],
            'seeder in a Seeders folder' => ['module:make-seed', ['name' => 'Seeders/Post'], 'database/seeders/Seeders/PostSeeder.php'],
        ];
    }

    /**
     * @param  array<string, string|bool>  $arguments
     */
    #[DataProvider('suffixedNames')]
    public function test_a_suffix_goes_on_the_class_name_and_the_folders_stay(string $command, array $arguments, string $file): void
    {
        $code = $this->artisan($command, $arguments + ['module' => 'Blog']);

        $this->assertSame(0, $code, Artisan::output());

        $path = $this->getModuleBasePath().'/'.$file;
        $class = $this->declaredClass($path);

        $this->assertNotNull($class, "{$file} declares no class");
        $this->assertSame($path, $this->psr4Path($this->psr4Map(), $class));
        // On a case-insensitive filesystem the file reads under any casing: check the name on disk.
        $this->assertContains(basename($path), scandir(dirname($path)) ?: []);
    }

    public function test_a_nested_model_creates_the_migration_for_its_table(): void
    {
        $this->artisan('module:make-model', ['model' => 'Admin/Post', 'module' => 'Blog', '--migration' => true]);

        $migrations = $this->finder->glob($this->getModuleBasePath().'/database/migrations/*.php');

        $this->assertCount(1, $migrations);
        $this->assertStringEndsWith('_create_posts_table.php', $migrations[0]);
        $this->assertStringContainsString("Schema::create('posts'", $this->finder->get($migrations[0]));
    }

    public function test_an_observer_for_a_model_named_this_gets_a_valid_parameter(): void
    {
        $this->artisan('module:make-observer', ['name' => 't_his', 'module' => 'Blog']);

        $file = $this->getModuleAppPath().'/Observers/THisObserver.php';

        $this->assertSame('Modules\Blog\Observers\THisObserver', $this->declaredClass($file));
        $this->assertStringContainsString('public function created(THis $model): void {}', $this->finder->get($file));
    }

    public function test_a_component_named_with_backslashes_refers_to_the_view_it_generates(): void
    {
        $this->artisan('module:make-component', ['name' => 'api\\v2\\payments', 'module' => 'Blog']);

        $class = $this->finder->get($this->getModuleAppPath().'/View/Components/Api/V2/Payments.php');

        $this->assertSame(1, preg_match("/view\\('blog::([^']+)'\\)/", $class, $view), $class);
        // Laravel's view finder turns the dots of a view name into folders.
        $this->assertFileExists($this->getModuleBasePath().'/resources/views/'.str_replace('.', '/', $view[1]).'.blade.php');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function componentNamesWithExtraSlashes(): array
    {
        return [
            'double slash' => ['Admin//Post', 'Admin/Post'],
            'trailing slash' => ['Admin/Post/', 'Admin/Post'],
        ];
    }

    #[DataProvider('componentNamesWithExtraSlashes')]
    public function test_a_component_named_with_extra_slashes_refers_to_the_view_it_generates(string $name, string $class): void
    {
        $this->artisan('module:make-component', ['name' => $name, 'module' => 'Blog']);

        $code = $this->finder->get($this->getModuleAppPath().'/View/Components/'.$class.'.php');
        $views = array_map(fn (SplFileInfo $file) => $file->getPathname(), $this->finder->allFiles($this->getModuleBasePath().'/resources/views/components/admin', true));

        // Compare as strings: the filesystem would also find "admin//post.blade.php", and
        // "admin/post/" named the view after a file called ".blade.php".
        $this->assertStringContainsString("view('blog::components.admin/post')", $code);
        $this->assertSame([$this->getModuleBasePath().'/resources/views/components/admin/post.blade.php'], $views);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function eventNames(): array
    {
        return [
            'lower case folders' => ['admin/post_created'],
            'backslash separators' => ['admin\\post_created'],
        ];
    }

    #[DataProvider('eventNames')]
    public function test_a_listener_refers_to_the_event_module_make_event_declares(string $event): void
    {
        $this->artisan('module:make-event', ['name' => $event, 'module' => 'Blog']);
        $this->artisan('module:make-listener', ['name' => 'Admin/Notify', 'module' => 'Blog', '--event' => $event]);

        $class = $this->declaredClass($this->getModuleAppPath().'/Events/Admin/PostCreated.php');
        $listener = $this->finder->get($this->getModuleAppPath().'/Listeners/Admin/Notify.php');

        $this->assertSame('Modules\\Blog\\Events\\Admin\\PostCreated', $class);
        $this->assertStringContainsString("use {$class};", $listener);
        $this->assertStringContainsString('public function handle(PostCreated $event): void {}', $listener);
    }

    public function test_a_command_extending_the_health_indicator_generator_places_it_through_get_indicator_name(): void
    {
        $this->app[Kernel::class]->registerCommand(new class extends HealthIndicatorMakeCommand
        {
            protected $name = 'test:make-health-indicator';

            #[\Override]
            protected function getIndicatorName(): string
            {
                return 'Database/'.parent::getIndicatorName();
            }
        });

        $this->assertSame(0, $this->artisan('test:make-health-indicator', ['name' => 'Disk', 'module' => 'Blog']));

        $this->assertSame(
            'Modules\Blog\Health\Database\Disk',
            $this->declaredClass($this->getModuleAppPath().'/Health/Database/Disk.php')
        );
        $this->assertStringContainsString("'disk' => \\Modules\\Blog\\Health\\Database\\Disk::class,", Artisan::output());
    }

    public function test_it_does_not_generate_a_class_next_to_a_file_whose_name_differs_only_in_case(): void
    {
        // As an older version wrote "api/payments": the folder StudlyCased, the file not.
        $legacy = $this->getModuleAppPath().'/Actions/Api/payments.php';
        $this->finder->ensureDirectoryExists(dirname($legacy));
        $this->finder->put($legacy, "<?php\n");

        foreach ([[], ['--force' => true]] as $options) {
            $code = $this->artisan('module:make-action', ['name' => 'api/payments', 'module' => 'Blog'] + $options);

            $this->assertNotSame(0, $code);
            $this->assertStringContainsString('Actions/Api/payments.php already exists with a name that differs only in case', Artisan::output());
        }

        $this->assertSame(['payments.php'], array_map(fn (SplFileInfo $file) => $file->getFilename(), $this->finder->files(dirname($legacy))));
        $this->assertSame("<?php\n", $this->finder->get($legacy));
    }

    public function test_it_does_not_generate_into_a_folder_whose_name_differs_only_in_case(): void
    {
        $this->finder->ensureDirectoryExists($this->getModuleAppPath().'/Actions/api');

        $code = $this->artisan('module:make-action', ['name' => 'api/Payments', 'module' => 'Blog']);

        $this->assertNotSame(0, $code);
        $this->assertStringContainsString('Actions/api already exists with a name that differs only in case', Artisan::output());
        $this->assertSame([], $this->finder->allFiles($this->getModuleAppPath().'/Actions'));
    }

    public function test_a_config_file_is_not_held_up_by_a_folder_whose_name_differs_only_in_case(): void
    {
        // Config files keep the name as typed, so config/services and config/Services are distinct on Linux.
        $this->finder->ensureDirectoryExists($this->getModuleBasePath().'/config/Services');
        $this->finder->put($this->getModuleBasePath().'/config/Services/billing.php', "<?php\n\nreturn [];\n");

        $code = $this->artisan('module:make-config', ['name' => 'services/stripe', 'module' => 'Blog']);

        $this->assertSame(0, $code, Artisan::output());
    }

    /**
     * The generators to run, with the argument that takes the class name.
     *
     * @return array<string, string>
     */
    private function classGenerators(): array
    {
        $generators = [];

        foreach (ConsoleServiceProvider::defaultCommands() as $class) {
            if (! is_subclass_of($class, GeneratorCommand::class)) {
                continue;
            }

            $command = $this->app->make($class);

            if (in_array($command->getName(), self::NOT_CLASS_NAMES, true)) {
                continue;
            }

            foreach ($command->getDefinition()->getArguments() as $argument) {
                if ($argument->isRequired() && $argument->getName() !== 'module') {
                    $generators[$command->getName()] = $argument->getName();
                }
            }
        }

        return $generators;
    }

    /**
     * The PSR-4 prefixes of the module's composer.json, autoload and autoload-dev.
     *
     * @return array<string, string>
     */
    private function psr4Map(): array
    {
        $composer = json_decode($this->finder->get($this->getModuleBasePath().'/composer.json'), true);

        return ($composer['autoload']['psr-4'] ?? []) + ($composer['autoload-dev']['psr-4'] ?? []);
    }

    /**
     * The file PSR-4 autoloading loads the class from, by the longest matching prefix.
     *
     * @param  array<string, string>  $psr4
     */
    private function psr4Path(array $psr4, string $class): ?string
    {
        $matches = array_filter(array_keys($psr4), fn (string $prefix): bool => str_starts_with($class, $prefix));

        if ($matches === []) {
            return null;
        }

        usort($matches, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $prefix = $matches[0];

        return $this->getModuleBasePath().'/'.rtrim($psr4[$prefix], '/').'/'
            .str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }

    /**
     * The fully qualified name of the class, interface, trait or enum the file declares, or
     * null for a PHP file without one (such as a Blade view). The file must be valid PHP.
     */
    private function declaredClass(string $file): ?string
    {
        if (! str_ends_with($file, '.php')) {
            return null;
        }

        $code = $this->finder->get($file);

        try {
            \PhpToken::tokenize($code, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $this->fail("{$file} is not valid PHP: {$e->getMessage()}\n{$code}");
        }

        if (preg_match('/^(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+(\w+)/m', $code, $class) !== 1) {
            return null;
        }

        $namespace = preg_match('/^namespace\s+([\w\\\\]+);/m', $code, $match) === 1 ? $match[1].'\\' : '';

        return $namespace.$class[1];
    }

    /**
     * @return list<string>
     */
    private function moduleFiles(): array
    {
        return array_map(
            fn (SplFileInfo $file) => $file->getPathname(),
            $this->finder->allFiles($this->getModuleBasePath())
        );
    }
}
