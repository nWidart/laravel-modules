<?php

namespace Nwidart\Modules\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Module;
use Orchestra\Testbench\Attributes\DefineEnvironment;

class ModuleHelperTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createModule();
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    public function test_module_returns_true_when_found(): void
    {
        $this->assertTrue(module('Blog'));
    }

    public function test_module_returns_instance_when_instance_parameter_is_true(): void
    {
        $module = module('Blog', true);

        $this->assertInstanceOf(Module::class, $module);
        $this->assertEquals('Blog', $module->getName());
    }

    public function test_module_returns_false_when_disabled(): void
    {
        Artisan::call('module:disable Blog');

        $this->assertFalse(module('Blog'));
    }

    public function test_module_returns_instance_when_disabled_and_instance_parameter_is_true(): void
    {
        Artisan::call('module:disable Blog');

        $module = module('Blog', true);

        $this->assertInstanceOf(Module::class, $module);
        $this->assertEquals('Blog', $module->getName());
    }

    public function test_module_directive_renders_content_when_module_is_enabled(): void
    {
        $this->assertFalse($this->app->resolved('blade.compiler'));

        $blade = "@module('Blog') Enabled @endmodule";

        $this->assertStringContainsString('Enabled', Blade::render($blade));
    }

    #[DefineEnvironment('resolveBladeBeforeBoot')]
    public function test_module_directive_is_registered_on_an_already_resolved_compiler(): void
    {
        $this->assertTrue($this->app->resolved('blade.compiler'));
        $this->assertSame('Enabled', trim(Blade::render("@module('Blog') Enabled @endmodule")));
    }

    public function test_module_directive_does_not_render_content_when_module_is_disabled(): void
    {
        Artisan::call('module:disable Blog');

        $blade = "@module('Blog') Enabled @endmodule";

        $this->assertStringNotContainsString('Enabled', Blade::render($blade));
    }

    protected function resolveBladeBeforeBoot($app): void
    {
        $app->make('blade.compiler');
    }
}
