<?php

namespace Nwidart\Modules\Tests;

use Nwidart\Modules\Exceptions\InvalidJsonException;
use Nwidart\Modules\Json;

class JsonTest extends BaseTestCase
{
    /**
     * @var Json
     */
    private $json;

    protected function setUp(): void
    {
        parent::setUp();
        $path = __DIR__.'/stubs/valid/module.json';
        $this->json = new Json($path, $this->app['files']);
    }

    public function test_it_gets_the_file_path(): void
    {
        $path = __DIR__.'/stubs/valid/module.json';

        $this->assertEquals($path, $this->json->getPath());
    }

    public function test_it_throws_an_exception_with_invalid_json(): void
    {
        $path = __DIR__.'/stubs/InvalidJsonModule/module.json';

        $this->expectException(InvalidJsonException::class);
        $this->expectExceptionMessage('Error processing file: '.$path.'. Error: Syntax error');

        new Json($path, $this->app['files']);
    }

    public function test_it_gets_attributes_from_json_file(): void
    {
        $this->assertEquals('Order', $this->json->get('name'));
        $this->assertEquals('order', $this->json->get('alias'));
        $this->assertEquals('My demo module', $this->json->get('description'));
        $this->assertEquals('0.1', $this->json->get('version'));
        $this->assertEquals(['my', 'stub', 'module'], $this->json->get('keywords'));
        $this->assertEquals(1, $this->json->get('active'));
        $this->assertEquals(1, $this->json->get('order'));
    }

    public function test_it_reads_attributes_from_magic_get_method(): void
    {
        $this->assertEquals('Order', $this->json->name);
        $this->assertEquals('order', $this->json->alias);
        $this->assertEquals('My demo module', $this->json->description);
        $this->assertEquals('0.1', $this->json->version);
        $this->assertEquals(['my', 'stub', 'module'], $this->json->keywords);
        $this->assertEquals(1, $this->json->active);
        $this->assertEquals(1, $this->json->order);
    }

    public function test_it_makes_json_class(): void
    {
        $path = __DIR__.'/stubs/valid/module.json';
        $json = Json::make($path, $this->app['files']);

        $this->assertInstanceOf(Json::class, $json);
    }

    public function test_it_sets_a_path(): void
    {
        $path = __DIR__.'/stubs/valid/module.json';
        $this->assertEquals($path, $this->json->getPath());

        $this->json->setPath('some/path.json');
        $this->assertEquals('some/path.json', $this->json->getPath());
    }

    public function test_it_decodes_json(): void
    {
        $expected = '{
    "name": "Order",
    "alias": "order",
    "description": "My demo module",
    "version": "0.1",
    "keywords": [
        "my",
        "stub",
        "module"
    ],
    "active": 1,
    "order": 1,
    "providers": [
        "Modules\\\Order\\\Providers\\\OrderServiceProvider",
        "Modules\\\Order\\\Providers\\\EventServiceProvider",
        "Modules\\\Order\\\Providers\\\RouteServiceProvider"
    ],
    "aliases": [],
    "files": []
}';
        $this->assertEquals($expected, $this->json->toJsonPretty());
    }

    public function test_it_sets_a_key_value(): void
    {
        $this->json->set('key', 'value');

        $this->assertEquals('value', $this->json->get('key'));
    }

    public function test_it_forgets_a_key(): void
    {
        $this->json->set('key', 'value');

        $this->assertSame($this->json, $this->json->forget('key'));
        $this->assertArrayNotHasKey('key', $this->json->getAttributes());
    }

    public function test_it_can_be_casted_to_string(): void
    {
        $expected = '{
    "name": "Order",
    "alias": "order",
    "description": "My demo module",
    "version": "0.1",
    "keywords": [
        "my",
        "stub",
        "module"
    ],
    "active": 1,
    "order": 1,
    "providers": [
        "Modules\\\Order\\\Providers\\\OrderServiceProvider",
        "Modules\\\Order\\\Providers\\\EventServiceProvider",
        "Modules\\\Order\\\Providers\\\RouteServiceProvider"
    ],
    "aliases":{},
    "files": [
    ]
}
';
        $this->assertEquals($expected, (string) $this->json);
    }
}
