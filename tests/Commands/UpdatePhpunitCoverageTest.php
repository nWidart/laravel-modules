<?php

namespace Commands;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class UpdatePhpunitCoverageTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (file_exists(base_path('modules_statuses.json'))) {
            unlink(base_path('modules_statuses.json'));
        }

        if (file_exists(base_path('phpunit.xml'))) {
            unlink(base_path('phpunit.xml'));
        }
    }

    public function test_no_phpunit_file(): void
    {
        $code = $this->artisan('module:update-phpunit-coverage');

        $this->assertSame(100, $code);
    }

    public function test_no_modules_statuses_file(): void
    {
        $this->makePhpunit();

        $code = $this->artisan('module:update-phpunit-coverage');

        $this->assertSame(99, $code);
    }

    protected function tearDown(): void
    {
        foreach (['Blog', 'Shop', 'Old'] as $module) {
            (new Filesystem)->deleteDirectory(base_path("modules/{$module}"));
        }

        @unlink(base_path('modules_statuses.json'));
        @unlink(base_path('phpunit.xml'));

        parent::tearDown();
    }

    public function test_it_keeps_user_entries_and_only_manages_module_entries(): void
    {
        $this->makeModuleAppFolders('Blog', 'Shop', 'Old');
        $this->MakeModulesStatuses(json_encode(['Blog' => true, 'Shop' => false]));
        $this->writePhpunitSource(<<<'XML'
  <source>
    <include>
      <directory>app</directory>
      <directory suffix=".php">./src/Support</directory>
      <directory suffix=".php">./modules/Shop/app/</directory>
      <directory suffix=".php">./modules/Old/app</directory>
      <directory>./modules/Shop/routes</directory>
    </include>
    <exclude>
      <directory>./app/Legacy</directory>
    </exclude>
  </source>
XML);

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame([
            ['app', null],
            ['./src/Support', '.php'],
            ['./modules/Shop/routes', null],
            ['./modules/Blog/app/', '.php'],
        ], $this->includedDirectories());
        $this->assertStringContainsString('<directory>./app/Legacy</directory>', file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_keeps_an_existing_entry_of_an_enabled_module_and_runs_idempotently(): void
    {
        $this->makeModuleAppFolders('Blog', 'Shop');
        $this->MakeModulesStatuses(json_encode(['Blog' => true, 'Shop' => true]));
        $this->writePhpunitSource(<<<'XML'
  <source>
    <include>
      <directory>app</directory>
      <directory suffix="Model.php">modules/Blog/app</directory>
    </include>
  </source>
XML);

        $this->artisan('module:update-phpunit-coverage');
        $first = file_get_contents(base_path('phpunit.xml'));
        $this->artisan('module:update-phpunit-coverage');

        $this->assertSame($first, file_get_contents(base_path('phpunit.xml')));
        $this->assertSame([
            ['app', null],
            ['modules/Blog/app', 'Model.php'],
            ['./modules/Shop/app/', '.php'],
        ], $this->includedDirectories());
    }

    public function test_it_creates_the_source_element_when_it_is_missing(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        $this->writePhpunitSource('');

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame([
            ['./app', null],
            ['./modules/Blog/app/', '.php'],
        ], $this->includedDirectories());
    }

    public function test_it_creates_the_include_element_when_source_has_none(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        $this->writePhpunitSource(<<<'XML'
  <source>
    <exclude>
      <directory>./app/Legacy</directory>
    </exclude>
  </source>
XML);

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame([
            ['./app', null],
            ['./modules/Blog/app/', '.php'],
        ], $this->includedDirectories());
        $this->assertStringContainsString('<directory>./app/Legacy</directory>', file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_only_changes_the_added_and_removed_lines(): void
    {
        $this->makeModuleAppFolders('Blog', 'Shop');
        $this->MakeModulesStatuses(json_encode(['Blog' => true, 'Shop' => false]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <!-- The application code. -->
            <directory>app</directory>
            <directory suffix='.php'>./src</directory>
            <directory
                suffix="Test.php"
            >./lib</directory>
            <directory suffix=".php">./modules/Shop/app/</directory>
        </include>
    </source>

XML));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <!-- The application code. -->
            <directory>app</directory>
            <directory suffix='.php'>./src</directory>
            <directory
                suffix="Test.php"
            >./lib</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_a_created_source_element_follows_the_file_indentation(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(''));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit('', <<<'XML'

    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>
XML), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_a_created_include_element_follows_the_file_indentation(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(<<<'XML'
    <source>
        <exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
        <exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    /**
     * A phpunit.xml indented with 4 spaces, with a multi-line root tag.
     */
    private function formattedPhpunit(string $source, string $end = ''): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
    </testsuites>
{$source}    <php>
        <env name="APP_ENV" value="testing" />
    </php>{$end}
</phpunit>

XML;
    }

    public function test_it_warns_about_a_module_entry_it_cannot_remove(): void
    {
        $this->makeModuleAppFolders('Shop');
        $this->MakeModulesStatuses(json_encode(['Shop' => false]));
        $xml = $this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>app</directory>
            <directory
                suffix=".php"
            >./modules/Shop/app/</directory>
        </include>
    </source>

XML);
        file_put_contents(base_path('phpunit.xml'), $xml);

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertStringContainsString('Could not remove the entry [modules/Shop/app] from phpunit.xml', Artisan::output());
        $this->assertSame($xml, file_get_contents(base_path('phpunit.xml')));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptySourceElements(): array
    {
        return [
            'empty element' => ['<source></source>'],
            'self-closing element' => ['<source/>'],
            'self-closing element with a space' => ['<source />'],
        ];
    }

    #[DataProvider('emptySourceElements')]
    public function test_it_expands_an_empty_source_element(string $source): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit("    {$source}\n"));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
        $this->assertStringContainsString('phpunit.xml updated with enabled module directories.', Artisan::output());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptySourceElementsWithAttributes(): array
    {
        return [
            'empty element' => ['<source ignoreIndirectDeprecations="true" restrictNotices="true"></source>'],
            'self-closing element' => ['<source ignoreIndirectDeprecations="true" restrictNotices="true" />'],
        ];
    }

    #[DataProvider('emptySourceElementsWithAttributes')]
    public function test_it_keeps_the_attributes_of_an_empty_source_element(string $source): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit("    {$source}\n"));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source ignoreIndirectDeprecations="true" restrictNotices="true">
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_keeps_the_windows_line_endings_when_it_expands_an_empty_source_element(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), str_replace("\n", "\r\n", $this->formattedPhpunit("    <source/>\n")));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame(str_replace("\n", "\r\n", $this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>

XML)), file_get_contents(base_path('phpunit.xml')));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptyIncludeElements(): array
    {
        return [
            'empty element' => ['<include></include>'],
            'self-closing element' => ['<include/>'],
        ];
    }

    #[DataProvider('emptyIncludeElements')]
    public function test_it_expands_an_empty_include_element(string $include): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), str_replace("\n", "\r\n", $this->formattedPhpunit(<<<XML
    <source>
        {$include}
        <exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML)));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        // The element exists, so only the module entries are added, as in a non-empty <include>.
        $this->assertSame(str_replace("\n", "\r\n", $this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
        <exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML)), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_splits_a_source_element_written_on_one_line(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(<<<'XML'
    <source><exclude><directory>./app/Legacy</directory></exclude></source>

XML));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
        <exclude><directory>./app/Legacy</directory></exclude>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_adds_the_include_element_after_a_source_tag_followed_by_content(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(<<<'XML'
    <source><exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source>
        <include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
        <exclude>
            <directory>./app/Legacy</directory>
        </exclude>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    public function test_it_adds_entries_to_an_include_tag_on_the_source_line(): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        file_put_contents(base_path('phpunit.xml'), $this->formattedPhpunit(<<<'XML'
    <source><include>
            <directory>./app</directory>
        </include>
    </source>

XML));

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $this->assertSame($this->formattedPhpunit(<<<'XML'
    <source><include>
            <directory>./app</directory>
            <directory suffix=".php">./modules/Blog/app/</directory>
        </include>
    </source>

XML), file_get_contents(base_path('phpunit.xml')));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function layoutsItCannotEdit(): array
    {
        return [
            'source and include on one line' => ["    <source><include><directory>./app</directory></include></source>\n"],
            'include closed on a directory line' => ["    <source>\n        <include>\n            <directory>./app</directory></include>\n    </source>\n"],
            'self-closing source followed by content' => ["    <source/><!-- coverage -->\n"],
        ];
    }

    #[DataProvider('layoutsItCannotEdit')]
    public function test_it_warns_without_reporting_success_when_it_cannot_add_the_entries(string $source): void
    {
        $this->makeModuleAppFolders('Blog');
        $this->MakeModulesStatuses(json_encode(['Blog' => true]));
        $xml = $this->formattedPhpunit($source);
        file_put_contents(base_path('phpunit.xml'), $xml);

        $this->assertSame(0, $this->artisan('module:update-phpunit-coverage'));

        $output = Artisan::output();
        $this->assertStringContainsString('Could not find where to add the module entries in phpunit.xml: add them by hand.', $output);
        $this->assertStringNotContainsString('phpunit.xml updated', $output);
        $this->assertSame($xml, file_get_contents(base_path('phpunit.xml')));
    }

    public function test_invalid_statuses_json_fails_with_a_clear_message(): void
    {
        // With the file activator, artisan stops at boot on such a file; another activator lets the command run.
        $this->makePhpunit();
        $this->MakeModulesStatuses('{"Blog": tru');

        $this->assertSame(98, $this->artisan('module:update-phpunit-coverage'));
        $this->assertStringContainsString('Error decoding JSON from', Artisan::output());
    }

    public function test_invalid_phpunit_xml_fails_with_a_clear_message(): void
    {
        $this->MakeModulesStatuses(json_encode([]));
        file_put_contents(base_path('phpunit.xml'), '<phpunit><source>');

        $this->assertSame(97, $this->artisan('module:update-phpunit-coverage'));
        $this->assertStringContainsString('Error parsing XML from', Artisan::output());
    }

    private function makeModuleAppFolders(string ...$modules): void
    {
        foreach ($modules as $module) {
            mkdir(base_path("modules/{$module}/app"), 0777, true);
        }
    }

    private function writePhpunitSource(string $source): void
    {
        file_put_contents(base_path('phpunit.xml'), <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="vendor/autoload.php" colors="true">
  <testsuites>
    <testsuite name="Unit">
      <directory>tests/Unit</directory>
    </testsuite>
  </testsuites>
{$source}
</phpunit>
XML);
    }

    /**
     * @return list<array{0: string, 1: string|null}>
     */
    private function includedDirectories(): array
    {
        $xml = simplexml_load_file(base_path('phpunit.xml'));

        return array_map(
            fn ($directory): array => [(string) $directory, isset($directory['suffix']) ? (string) $directory['suffix'] : null],
            $xml->xpath('/phpunit/source/include/directory')
        );
    }

    private function MakePhpunit()
    {
        $phpunit = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd" bootstrap="vendor/autoload.php" colors="true">
  <testsuites>
    <testsuite name="Modules">
      <directory suffix="Test.php">./Modules/*/Tests/Feature</directory>
      <directory suffix="Test.php">./Modules/*/Tests/Unit</directory>
    </testsuite>
  </testsuites>
  <source>
    <include>
      <directory>./app</directory>
    </include>
  </source>
  <php>
    <env name="APP_ENV" value="testing"/>
    <env name="BCRYPT_ROUNDS" value="4"/>
    <env name="CACHE_DRIVER" value="array"/>
    <env name="DB_CONNECTION" value="sqlite"/>
    <env name="DB_DATABASE" value=":memory:"/>
    <env name="MAIL_MAILER" value="array"/>
    <env name="PULSE_ENABLED" value="false"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="TELESCOPE_ENABLED" value="false"/>
  </php>
</phpunit>
XML;

        file_put_contents(base_path('phpunit.xml'), $phpunit);
    }

    private function MakeModulesStatuses($value)
    {
        $modulesStatusPath = base_path('modules_statuses.json');
        file_put_contents($modulesStatusPath, $value);
    }
}
