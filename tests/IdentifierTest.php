<?php

namespace Toyi\Identifier\Tests;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class IdentifierTest extends TestCase
{
    protected IdentifierModel $foo;

    protected IdentifierModel $bar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->foo = new IdentifierModel();
        $this->foo->identifier = 'foo';
        $this->foo->other_key = 'hello';
        $this->foo->name = 'Foo';
        $this->foo->save();

        $this->bar = new IdentifierModel();
        $this->bar->identifier = 'bar';
        $this->bar->other_key = 'world';
        $this->bar->name = 'Bar';
        $this->bar->save();
    }

    public function test_model_can_be_retrived_with_identifier()
    {
        $model = IdentifierModel::getModelByIdentifier('bar');

        $this->assertTrue($model instanceof IdentifierModel);
        $this->assertTrue($model == 'bar');
        $this->assertTrue($model->id == $this->bar->id);
    }

    public function test_id_can_be_retrived_with_identifier()
    {
        $model_id = IdentifierModel::getIdByIdentifier('bar');

        $this->assertTrue($model_id == $this->bar->id);
    }

    public function test_identifier_can_be_checked()
    {
        $check_true = IdentifierModel::checkIdentifier(2, 'bar');
        $check_false = IdentifierModel::checkIdentifier(2, 'foo');

        $this->assertTrue($check_true);
        $this->assertFalse($check_false);
    }

    public function test_identifier_are_cached_the_first_time_they_are_retrieved()
    {
        IdentifierModel::resetFetchedIdentifiers();

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.id'));

        IdentifierModel::getIdByIdentifier('bar');

        $this->assertTrue(IdentifierModel::identifierHasBeenFetched('bar.id'));

        IdentifierModel::resetFetchedIdentifiers();

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.id'));
    }

    public function test_identifier_are_cached_the_first_time_they_are_retrieved_with_model()
    {
        IdentifierModel::resetFetchedIdentifiers();

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.*'));
        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.id'));

        IdentifierModel::getModelByIdentifier('bar');

        $this->assertTrue(IdentifierModel::identifierHasBeenFetched('bar.*'));
        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.id'));

        IdentifierModel::getIdByIdentifier('bar');

        $this->assertTrue(IdentifierModel::identifierHasBeenFetched('bar.*'));
        $this->assertTrue(IdentifierModel::identifierHasBeenFetched('bar.id'));

        IdentifierModel::resetFetchedIdentifiers();

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.*'));
        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.id'));
    }

    public function test_identifier_are_not_cached_when_its_disabled()
    {
        Config::set('identifier.cache.enabled', false);

        IdentifierModel::resetFetchedIdentifiers();

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.*'));

        IdentifierModel::getModelByIdentifier('bar');

        $this->assertFalse(IdentifierModel::identifierHasBeenFetched('bar.*'));
    }

    public function test_identifiers_are_fetched_again_once_the_container_forgets_its_scoped_instances()
    {
        $this->assertSame('Bar', IdentifierModel::getModelByIdentifier('bar')->name);

        DB::table('identifier_models')->where('identifier', 'bar')->update(['name' => 'Baz']);

        $this->assertSame('Bar', IdentifierModel::getModelByIdentifier('bar')->name);

        $this->app->forgetScopedInstances();

        $this->assertSame('Baz', IdentifierModel::getModelByIdentifier('bar')->name);
    }

    public function test_a_saved_model_is_fetched_again()
    {
        IdentifierModel::getModelByIdentifier('bar');

        $this->bar->name = 'Baz';
        $this->bar->save();

        $this->assertSame('Baz', IdentifierModel::getModelByIdentifier('bar')->name);
    }

    public function test_identifier_can_be_based_on_another_key()
    {
        $this->assertTrue(IdentifierModel::getIdentifierKey() == 'identifier');

        IdentifierModel::$key = 'other_key';

        $this->assertTrue(IdentifierModel::getIdByIdentifier('world') == $this->bar->id);

        $this->assertTrue(IdentifierModel::getIdentifierKey() == 'other_key');
    }
}
