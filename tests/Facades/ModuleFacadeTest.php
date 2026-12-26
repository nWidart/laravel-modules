<?php

namespace Nwidart\Modules\Tests\Facades;

use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Tests\BaseTestCase;

class ModuleFacadeTest extends BaseTestCase
{
    public function test_it_resolves_the_module_facade(): void
    {
        $modules = Module::all();

        $this->assertTrue(is_array($modules));
    }

    public function test_it_creates_macros_via_facade(): void
    {
        Module::macro('testMacro', function (): true {
            return true;
        });

        $this->assertTrue(Module::hasMacro('testMacro'));
    }

    public function test_it_calls_macros_via_facade(): void
    {
        Module::macro('testMacro', function (): string {
            return 'a value';
        });

        $this->assertEquals('a value', Module::testMacro());
    }
}
