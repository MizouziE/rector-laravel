<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Product;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Type;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Variation;

function makeVariations(string $relation, Type $type): void
{
    Product::factory()->has(Variation::factory(), $relation)->create();
    Variation::factory()->for($type)->create();
    Product::factory()->has(Variation::factory()->state(fn () => ['online' => true]))->create();
    Product::factory()->has(Variation::factory()->offline())->create();
    Product::factory()->has(Variation::factory(random_int(1, 3)))->create();
}

?>
