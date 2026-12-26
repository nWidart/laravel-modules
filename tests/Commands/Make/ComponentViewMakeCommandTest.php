<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Inspiring;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use Spatie\Snapshots\MatchesSnapshots;

class ComponentViewMakeCommandTest extends BaseTestCase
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
        $this->modulePath = $this->getModuleAppPath();
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    public function test_it_generates_the_component_view(): void
    {
        $code = $this->artisan('module:make-component-view', ['name' => 'Blog', 'module' => 'Blog']);
        $this->assertTrue(is_file($this->getModuleBasePath().'/resources/views/components/blog.blade.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content(): void
    {
        $code = $this->artisan('module:make-component-view', ['name' => 'Blog', 'module' => 'Blog']);
        $file = $this->finder->get($this->getModuleBasePath().'/resources/views/components/blog.blade.php');
        $this->assertTrue(str_contains($file, '<div>'));
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace(): void
    {
        $this->app['config']->set('modules.paths.generator.component-view.path', 'Resources/views/components/newDirectory');

        $code = $this->artisan('module:make-component-view', ['name' => 'Blog', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/Resources/views/components/newDirectory/blog.blade.php');

        $this->assertTrue(str_contains($file, '<div>'));
        $this->assertSame(0, $code);
    }

    public function test_it_writes_a_plain_text_quote_without_console_markup(): void
    {
        $code = $this->artisan('module:make-component-view', ['name' => 'Blog', 'module' => 'Blog']);
        $file = $this->finder->get($this->getModuleBasePath().'/resources/views/components/blog.blade.php');

        $this->assertSame(0, $code);
        $this->assertStringNotContainsString('<options=', $file);
        $this->assertStringNotContainsString('<fg=', $file);
        $this->assertStringNotContainsString('</>', $file);
        $this->assertMatchesRegularExpression('/^<div>\n    <!-- (.+) -->\n<\/div>\n$/', $file);

        preg_match('/<!-- (.+) -->/', $file, $matches);
        $this->assertContains($matches[1], Inspiring::quotes()->all());
    }
}
