<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

User::factory()->has(Post::factory()->state(['published' => true])->times(3))->create();
User::factory()->has(Post::factory(['published' => true])->times(3))->create();
User::factory()->has(Post::factory()->count(random_int(1, 3))->count(2))->create();
User::factory()->has(Post::factory(random_int(1, 3))->count(2))->create();
User::factory()->has(Post::factory()->state(['views' => random_int(1, 9)])->count(random_int(1, 3)))->create();
Post::factory()->for(User::factory()->count(2))->create();

?>
