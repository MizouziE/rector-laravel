<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Type;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Variation;

Variation::factory()->for(Type::factory())->create();
Variation::factory()->for(Type::factory(['name' => 'Colour']))->create();
Variation::factory()->for(Type::factory()->state(['name' => 'Colour']))->create();

?>
-----
<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Type;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Variation;

Variation::factory()->forType()->create();
Variation::factory()->forType(['name' => 'Colour'])->create();
Variation::factory()->forType(['name' => 'Colour'])->create();

?>
