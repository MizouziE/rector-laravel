<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

function makeUsers(array $defaults): void
{
    User::factory()->has(Post::factory(['published' => random_int(0, 1)])->state(['published' => true]))->create();
    User::factory()->has(Post::factory(['published' => true])->state(['published' => random_int(0, 1)]))->create();
    User::factory()->has(Post::factory([...$defaults])->state(['published' => true]))->create();
    User::factory()->has(Post::factory(['1' => 'draft'])->state(['published' => true]))->create();
    User::factory()->has(Post::factory(['published' => true])->state(fn () => ['featured' => false]))->create();
    User::factory()->has(Post::factory(['published' => true], ['featured' => false]))->create();
}

?>
