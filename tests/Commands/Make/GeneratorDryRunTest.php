<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Commands\Actions\ListGeneratorsCommand;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use Nwidart\Modules\Tests\Commands\Make\Concerns\InspectsGeneratorRuns;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\StreamOutput;

class GeneratorDryRunTest extends BaseTestCase
{
    use InspectsGeneratorRuns;

    protected function tearDown(): void
    {
        foreach (['Blog', 'Shop'] as $name) {
            if ($this->app[RepositoryInterface::class]->find($name) !== null) {
                $this->app[RepositoryInterface::class]->delete($name);
            }
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: array<string, bool>}>
     */
    public static function moduleTypes(): array
    {
        return [
            'web' => [[]],
            'without event provider' => [['--without-event-provider' => true]],
            'api' => [['--api' => true]],
            'plain' => [['--plain' => true]],
            'inertia' => [['--inertia' => true]],
        ];
    }

    /**
     * @param  array<string, bool>  $options
     */
    #[DataProvider('moduleTypes')]
    public function test_module_make_dry_run_lists_the_files_the_real_run_creates(array $options): void
    {
        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog']] + $options);

        $this->assertSame(0, $code);
        $this->assertSame($before, $this->listing(base_path()), 'The dry run wrote to the application.');
        $this->assertNull($this->app[RepositoryInterface::class]->find('Blog'));
        $this->assertSame('module:make', $document['command']);
        $this->assertTrue($document['dry_run']);
        $this->assertSame([], $document['errors']);

        foreach ($document['files'] as $file) {
            $this->assertSame(['path', 'exists', 'action'], array_keys($file));
            $this->assertFalse($file['exists'], $file['path']);
            $this->assertSame('create', $file['action'], $file['path']);
            $this->assertStringNotContainsString('..', $file['path']);
            $this->assertStringNotContainsString('//', $file['path']);
        }

        $paths = array_column($document['files'], 'path');
        $this->assertSame(array_values(array_unique($paths)), $paths, 'A path is listed twice.');

        // module.json comes after the folders' .gitkeep files and before the stub files.
        $modulePath = base_path('modules/Blog');
        $moduleJson = array_search("{$modulePath}/module.json", $paths, true);
        $this->assertIsInt($moduleJson);
        $this->assertStringEndsWith('/.gitkeep', $paths[$moduleJson - 1]);

        $modulesBefore = $this->listing(base_path('modules'));
        $this->assertSame(0, $this->artisan('module:make', ['name' => ['Blog']] + $options));

        $this->assertEqualsCanonicalizing($this->createdFiles($modulesBefore, $this->listing(base_path('modules'))), $paths);
    }

    public function test_model_all_dry_run_lists_the_files_the_real_run_creates(): void
    {
        $this->createModule('Blog');

        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true]);

        $this->assertSame(0, $code);
        $this->assertSame($before, $this->listing(base_path()), 'The dry run wrote to the application.');

        $appPath = $this->getModuleAppPath('Blog');
        $paths = array_column($document['files'], 'path');

        // The model first, then the files of the generators it calls, in the order it calls them.
        $this->assertSame("{$appPath}/Models/Post.php", $paths[0]);
        $this->assertSame("{$appPath}/Http/Controllers/PostController.php", $paths[1]);
        $this->assertCount(8, $paths);

        $modulesBefore = $this->listing(base_path('modules'));
        $this->assertSame(0, $this->artisan('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true]));

        $this->assertEqualsCanonicalizing(
            $this->withoutMigrationDates($this->createdFiles($modulesBefore, $this->listing(base_path('modules')))),
            $this->withoutMigrationDates($paths),
        );
    }

    public function test_model_all_dry_run_keeps_an_existing_file_and_fails_like_the_real_run(): void
    {
        $this->createModule('Blog');
        $this->artisan('module:make-controller', ['controller' => 'PostController', 'module' => 'Blog']);
        $controller = $this->getModuleAppPath('Blog').'/Http/Controllers/PostController.php';

        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true]);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame($before, $this->listing(base_path()));
        $this->assertSame(['path' => $controller, 'exists' => true, 'action' => 'keep'], $document['files'][1]);
        $this->assertSame(["File : {$controller} already exists."], $document['errors']);
        $this->assertCount(8, $document['files']);

        $this->assertSame(E_ERROR, $this->artisan('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true]));
    }

    public function test_model_all_force_dry_run_replaces_every_existing_file(): void
    {
        $this->createModule('Blog');
        $this->artisan('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true]);
        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--all' => true, '--force' => true]);

        $this->assertSame(0, $code);
        $this->assertSame($before, $this->listing(base_path()), 'The dry run wrote to the application.');
        $this->assertSame([], $document['errors']);
        $this->assertCount(8, $document['files']);

        $replaced = array_filter($document['files'], fn (array $file): bool => array_key_exists($file['path'], $before));

        // Every file but the migration, whose name holds the current second, exists already.
        $this->assertGreaterThanOrEqual(7, count($replaced));

        foreach ($document['files'] as $file) {
            $expected = array_key_exists($file['path'], $before)
                ? ['exists' => true, 'action' => 'replace']
                : ['exists' => false, 'action' => 'create'];

            $this->assertSame(['path' => $file['path']] + $expected, $file);
        }
    }

    public function test_force_replaces_an_existing_file(): void
    {
        $this->createModule('Blog');
        $this->artisan('module:make-model', ['model' => 'Post', 'module' => 'Blog']);
        $model = $this->getModuleAppPath('Blog').'/Models/Post.php';

        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--force' => true]);

        $this->assertSame(0, $code);
        $this->assertSame([['path' => $model, 'exists' => true, 'action' => 'replace']], $document['files']);
    }

    public function test_module_make_dry_run_for_an_existing_module_fails_like_the_real_run(): void
    {
        $this->createModule('Blog');
        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame($before, $this->listing(base_path()));
        $this->assertSame([], $document['files']);
        $this->assertSame(['Module [Blog] already exists!'], $document['errors']);
    }

    public function test_module_make_force_dry_run_deletes_the_module_first_and_deletes_nothing(): void
    {
        $this->createModule('Blog');
        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog'], '--force' => true]);

        $this->assertSame(0, $code);
        $this->assertSame($before, $this->listing(base_path()), 'The dry run changed the existing module.');
        $this->assertSame(['path' => base_path('modules/Blog'), 'exists' => true, 'action' => 'delete'], $document['files'][0]);

        foreach (array_slice($document['files'], 1) as $file) {
            $this->assertSame('create', $file['action'], $file['path']);
        }

        $this->assertContains(['path' => base_path('modules/Blog/module.json'), 'exists' => true, 'action' => 'create'], $document['files']);
    }

    public function test_module_make_force_dry_run_ignores_a_case_conflict_in_the_module_it_deletes(): void
    {
        $this->createModule('Blog');
        $provider = base_path('modules/Blog/app/Providers/BlogServiceProvider.php');
        rename($provider, dirname($provider).'/blogServiceProvider.php');

        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog'], '--force' => true]);

        $this->assertSame(0, $code, (string) json_encode($document['errors']));
        $this->assertSame([], $document['errors']);
        $this->assertContains($provider, array_column($document['files'], 'path'));
    }

    public function test_module_make_dry_run_lists_every_module(): void
    {
        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog', 'Shop']]);

        $this->assertSame(0, $code);

        $paths = array_column($document['files'], 'path');
        $this->assertContains(base_path('modules/Blog/app/Providers/BlogServiceProvider.php'), $paths);
        $this->assertContains(base_path('modules/Shop/app/Providers/ShopServiceProvider.php'), $paths);
        $this->assertDirectoryDoesNotExist(base_path('modules/Blog'));
        $this->assertDirectoryDoesNotExist(base_path('modules/Shop'));
    }

    public function test_module_make_dry_run_reports_an_invalid_name(): void
    {
        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['1Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame([], $document['files']);
        $this->assertSame(['The module name [1Blog] is not valid. Use letters, digits, "-", "_" or spaces, starting with a letter.'], $document['errors']);
    }

    public function test_module_make_dry_run_reports_invalid_generator_paths(): void
    {
        $this->app['config']->set('modules.paths.generator.model.path', 'Models');

        [$code, $document] = $this->dryRunJson('module:make', ['name' => ['Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame([], $document['files']);
        $this->assertCount(1, $document['errors']);
        $this->assertStringStartsWith('Generator paths must be inside paths.app_folder [app/]', $document['errors'][0]);
        $this->assertStringEndsWith('model (Models)', $document['errors'][0]);
        $this->assertDirectoryDoesNotExist(base_path('modules/Blog'));
    }

    public function test_generator_dry_run_reports_an_unknown_module(): void
    {
        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Missing']);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame(['command' => 'module:make-model', 'dry_run' => true, 'files' => [], 'errors' => ['Module [Missing] does not exist.']], $document);
    }

    public function test_generator_dry_run_reports_a_path_traversal(): void
    {
        $this->createModule('Blog');

        [$code, $document] = $this->dryRunJson('module:make-model', ['model' => '../Post', 'module' => 'Blog']);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame([], $document['files']);
        $this->assertSame(['The model [../Post] must not be an absolute path or contain ".." segments.'], $document['errors']);
    }

    public function test_generator_dry_run_reports_conflicting_inertia_frontends(): void
    {
        $this->createModule('Blog');

        [$code, $document] = $this->dryRunJson('module:make-inertia-page', ['name' => 'Index', 'module' => 'Blog', '--vue' => true, '--react' => true]);

        $this->assertSame(E_ERROR, $code);
        $this->assertSame([], $document['files']);
        $this->assertSame(['The --vue and --react options cannot be used together. Pass only one of --vue, --react or --svelte.'], $document['errors']);
    }

    public function test_dry_run_without_json_prints_one_line_per_file(): void
    {
        $this->createModule('Blog');
        $this->artisan('module:make-controller', ['controller' => 'PostController', 'module' => 'Blog']);
        $before = $this->listing(base_path());

        $code = Artisan::call('module:make-model', ['model' => 'Post', 'module' => 'Blog', '-c' => true, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertSame($before, $this->listing(base_path()));
        $this->assertStringContainsString('Dry run: these files would be written. Nothing was written.', $output);
        $this->assertStringContainsString('  create  modules/Blog/app/Models/Post.php', $output);
        $this->assertStringContainsString('  keep  modules/Blog/app/Http/Controllers/PostController.php (exists)', $output);
        $this->assertStringContainsString('already exists.', $output);
        $this->assertStringNotContainsString('Generating file', $output);
        $this->assertStringNotContainsString('DONE', $output);
    }

    public function test_a_second_call_of_the_command_is_not_in_json_mode(): void
    {
        $this->createModule('Blog');

        $this->dryRunJson('module:make-model', ['model' => 'Post', 'module' => 'Blog']);

        Artisan::call('module:make-model', ['model' => 'Post', 'module' => 'Blog', '--dry-run' => true]);

        $this->assertStringContainsString('  create  modules/Blog/app/Models/Post.php', Artisan::output());
    }

    public function test_dry_run_json_stdout_has_no_ansi_codes(): void
    {
        $this->createModule('Blog');

        $stdout = fopen('php://memory', 'w+');
        $output = new StreamOutput($stdout, decorated: true);

        $code = $this->app[Kernel::class]->handle(
            new ArrayInput(['command' => 'module:make-model', 'model' => 'Post', 'module' => 'Blog', '--all' => true, '--dry-run' => true, '--json' => true, '--ansi' => true]),
            $output,
        );

        rewind($stdout);
        $contents = (string) stream_get_contents($stdout);

        $this->assertSame(0, $code);
        $this->assertStringNotContainsString("\e[", $contents);
        $this->assertCount(1, explode("\n", trim($contents)));
        $this->assertCount(8, json_decode($contents, true, flags: JSON_THROW_ON_ERROR)['files']);
    }

    public function test_every_generator_has_dry_run_arguments(): void
    {
        $generators = array_keys(ListGeneratorsCommand::GROUPS);
        $generators = array_values(array_diff($generators, ['module:make']));
        sort($generators);

        $listed = array_keys(self::GENERATOR_ARGUMENTS);
        sort($listed);

        $this->assertSame($generators, $listed, 'Add the new generator to GeneratorDryRunTest::GENERATOR_ARGUMENTS.');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function generators(): array
    {
        return array_combine(
            array_keys(self::GENERATOR_ARGUMENTS),
            array_map(fn (string $name): array => [$name], array_keys(self::GENERATOR_ARGUMENTS)),
        );
    }

    #[DataProvider('generators')]
    public function test_every_generator_dry_run_lists_the_files_the_real_run_creates(string $command): void
    {
        $this->createModule('Blog');
        $arguments = self::GENERATOR_ARGUMENTS[$command] + ['module' => 'Blog'];

        $before = $this->listing(base_path());

        [$code, $document] = $this->dryRunJson($command, $arguments);

        $this->assertSame($before, $this->listing(base_path()), 'The dry run wrote to the application.');
        $this->assertSame($command, $document['command']);
        $this->assertSame([], $document['errors']);
        $this->assertNotEmpty($document['files'], 'The dry run lists no file.');

        $modulesBefore = $this->listing(base_path('modules'));
        $realCode = Artisan::call($command, $arguments);

        $this->assertSame($realCode, $code, 'The dry run exit code differs from the real run.');

        $created = array_filter($document['files'], fn (array $file): bool => $file['action'] === 'create');
        $this->assertEqualsCanonicalizing(
            $this->withoutMigrationDates($this->createdFiles($modulesBefore, $this->listing(base_path('modules')))),
            $this->withoutMigrationDates(array_column($created, 'path')),
        );

        foreach (array_diff_key($document['files'], $created) as $file) {
            $this->assertSame(['exists' => true, 'action' => 'replace'], ['exists' => $file['exists'], 'action' => $file['action']], $file['path']);
            $this->assertArrayHasKey($file['path'], $modulesBefore);
        }
    }

    /**
     * Run a command with --dry-run --json and decode its only output line.
     *
     * @param  array<string, mixed>  $arguments
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function dryRunJson(string $command, array $arguments): array
    {
        return $this->runJson($command, $arguments + ['--dry-run' => true, '--json' => true]);
    }
}
