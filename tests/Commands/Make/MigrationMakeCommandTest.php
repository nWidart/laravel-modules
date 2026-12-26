<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Support\Stub;
use Nwidart\Modules\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Snapshots\MatchesSnapshots;
use Symfony\Component\Process\Process;

class MigrationMakeCommandTest extends BaseTestCase
{
    use MatchesSnapshots;

    /**
     * @var Filesystem
     */
    private $finder;

    /**
     * @var string
     */
    private $modulePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finder = $this->app['files'];
        $this->createModule();
        $this->modulePath = $this->getModuleBasePath();
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    public function test_it_generates_a_new_migration_class(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'create_posts_table', 'module' => 'Blog']);

        $files = $this->finder->allFiles($this->modulePath.'/database/migrations');

        $this->assertCount(1, $files);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_create_migration_file_content(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'create_posts_table', 'module' => 'Blog']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_add_migration_file_content(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'add_something_to_posts_table', 'module' => 'Blog']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_delete_migration_file_content(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'delete_something_from_posts_table', 'module' => 'Blog']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_drop_migration_file_content(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'drop_posts_table', 'module' => 'Blog']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_default_migration_file_content(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'something_random_name', 'module' => 'Blog']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_plain_migration_with_the_plain_option(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'create_posts_table', 'module' => 'Blog', '--plain' => true]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertStringNotContainsString('Schema::create', $file);
        $this->assertMatchesSnapshot($file);
    }

    #[DataProvider('migrationNamesWithASchemaStub')]
    public function test_the_plain_option_ignores_the_migration_name_pattern(string $name): void
    {
        $code = $this->artisan('module:make-migration', ['name' => $name, 'module' => 'Blog', '--plain' => true, '--fields' => 'title:string']);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertSame(Stub::create('/migration/plain.stub', ['class' => Str::studly($name)])->render(), $file);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function migrationNamesWithASchemaStub(): array
    {
        return [
            'create' => ['create_posts_table'],
            'add' => ['add_title_to_posts_table'],
            'delete' => ['remove_title_from_posts_table'],
            'drop' => ['drop_posts_table'],
        ];
    }

    public function test_it_generates_foreign_key_constraints(): void
    {
        $code = $this->artisan('module:make-migration', ['name' => 'create_posts_table', 'module' => 'Blog', '--fields' => 'belongsTo:user:id:users']);

        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');
        $fileName = $migrations[0]->getRelativePathname();
        $file = $this->finder->get($this->modulePath.'/database/migrations/'.$fileName);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_valid_create_migration_with_complex_fields(): void
    {
        $code = $this->artisan('module:make-migration', [
            'name' => 'create_posts_table',
            'module' => 'Blog',
            '--fields' => "title:string:default('Hello World'), amount:decimal(8,2):default(0), starts_at:time:default('12:00'), belongsTo:user:id:users, belongsTo:category:id:categories, soft_delete, remember_token",
        ]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertValidPhp($file);
        $this->assertStringContainsString("\$table->string('title')->default('Hello World');", $file);
        $this->assertStringContainsString("\$table->decimal('amount', 8, 2)->default(0);", $file);
        $this->assertStringContainsString("\$table->foreign('user_id')->references('id')->on('users');", $file);
        $this->assertStringContainsString("\$table->foreign('category_id')->references('id')->on('categories');", $file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_generates_a_valid_add_migration_that_reverses_its_fields(): void
    {
        $code = $this->artisan('module:make-migration', [
            'name' => 'add_author_to_posts_table',
            'module' => 'Blog',
            '--fields' => "belongsTo:user:id:users, belongsTo:category:id:categories, status:string:default('in review'), soft_delete, remember_token",
        ]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertValidPhp($file);
        $this->assertStringContainsString("\$table->dropForeign(['user_id']);", $file);
        $this->assertStringContainsString("\$table->dropForeign(['category_id']);", $file);
        $this->assertStringContainsString('$table->dropSoftDeletes();', $file);
        $this->assertStringContainsString('$table->dropRememberToken();', $file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_generates_a_valid_delete_migration_that_reverses_its_fields(): void
    {
        $code = $this->artisan('module:make-migration', [
            'name' => 'remove_author_from_posts_table',
            'module' => 'Blog',
            '--fields' => 'belongsTo:user:id:users, soft_delete',
        ]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertValidPhp($file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_finds_the_table_name_without_a_table_suffix(): void
    {
        $code = $this->artisan('module:make-migration', [
            'name' => 'add_votes_to_posts',
            'module' => 'Blog',
            '--fields' => 'votes:integer',
        ]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertValidPhp($file);
        $this->assertStringContainsString("Schema::table('posts', function (Blueprint \$table) {", $file);
        $this->assertStringNotContainsString("Schema::table('',", $file);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function migrationsWithFieldsProvider(): array
    {
        return [
            'create' => ['create_posts_table'],
            'add' => ['add_author_to_posts_table'],
            'delete' => ['remove_author_from_posts_table'],
            'drop' => ['drop_posts_table'],
        ];
    }

    #[DataProvider('migrationsWithFieldsProvider')]
    public function test_it_indents_every_field_line_with_spaces_only(string $name): void
    {
        $code = $this->artisan('module:make-migration', [
            'name' => $name,
            'module' => 'Blog',
            '--fields' => 'title:string, body:text:nullable, belongsTo:user:id:users, soft_delete',
        ]);

        $file = $this->getGeneratedMigration();

        $this->assertSame(0, $code);
        $this->assertValidPhp($file);
        $this->assertStringNotContainsString("\t", $file);
        // No blank line between the last field and the end of the closure.
        $this->assertStringNotContainsString("\n\n        });", $file);

        $lines = array_filter(explode("\n", $file), fn (string $line): bool => str_contains($line, '$table->'));
        $this->assertNotEmpty($lines);

        foreach ($lines as $line) {
            $this->assertMatchesRegularExpression('/^ {12}\$table->/', $line);
        }
    }

    public function test_it_aligns_the_fields_of_a_create_migration_with_the_stub(): void
    {
        $this->artisan('module:make-migration', [
            'name' => 'create_posts_table',
            'module' => 'Blog',
            '--fields' => 'title:string, belongsTo:user:id:users',
        ]);

        $expected = <<<'PHP'
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->integer('user_id')->unsigned();
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamps();
        });
PHP;

        $this->assertStringContainsString($expected, $this->getGeneratedMigration());
    }

    private function getGeneratedMigration(): string
    {
        $migrations = $this->finder->allFiles($this->modulePath.'/database/migrations');

        $this->assertCount(1, $migrations);

        return $this->finder->get($migrations[0]->getPathname());
    }

    private function assertValidPhp(string $contents): void
    {
        $path = tempnam(sys_get_temp_dir(), 'migration').'.php';
        file_put_contents($path, $contents);

        try {
            $process = new Process([PHP_BINARY, '-l', $path]);
            $process->run();

            $this->assertTrue($process->isSuccessful(), 'Generated migration is not valid PHP: '.$process->getOutput().$process->getErrorOutput());
        } finally {
            @unlink($path);
            @unlink(substr($path, 0, -4));
        }
    }
}
