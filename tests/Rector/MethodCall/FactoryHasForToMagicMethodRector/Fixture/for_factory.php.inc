<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

Post::factory()->for(User::factory())->create();
Post::factory()->for(User::factory(['name' => 'Taylor']))->create();
Post::factory()->for(User::factory()->state(['name' => 'Taylor']))->create();

?>
-----
<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

Post::factory()->forUser()->create();
Post::factory()->forUser(['name' => 'Taylor'])->create();
Post::factory()->forUser(['name' => 'Taylor'])->create();

?>
