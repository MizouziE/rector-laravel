<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

User::factory()->has(Post::factory())->create();
User::factory()->has(Post::factory()->count(2))->create();
User::factory()->has(Post::factory()->times(3))->create();
User::factory()->has(Post::factory()->count(2)->count(3))->create();
User::factory()->has(Post::factory(3)->count(2))->create();
User::factory()->has(Post::factory(3)->count(null))->create();
User::factory()->has(Post::factory()->count(3)->state(['published' => true]))->create();
User::factory()->has(Post::factory()->state(['published' => true])->count(3))->create();
User::factory()->has(Post::factory()->state(['published' => true])->state(['featured' => false]))->create();

?>
-----
<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

User::factory()->hasPosts()->create();
User::factory()->hasPosts(2)->create();
User::factory()->hasPosts(3)->create();
User::factory()->hasPosts(3)->create();
User::factory()->hasPosts(2)->create();
User::factory()->hasPosts()->create();
User::factory()->hasPosts(3, ['published' => true])->create();
User::factory()->hasPosts(3, ['published' => true])->create();
User::factory()->hasPosts(['published' => true, 'featured' => false])->create();

?>
