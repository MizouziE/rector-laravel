<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

function makePosts(string $relation, User $user): void
{
    User::factory()->has(Post::factory(), $relation)->create();
    Post::factory()->for($user)->create();
    User::factory()->has(Post::factory()->state(fn () => ['published' => true]))->create();
    User::factory()->has(Post::factory()->draft())->create();
    User::factory()->has(Post::factory(random_int(1, 3)))->create();
}

?>
