<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

function makePosts(string $relation, User $user, array $factories, mixed $count, array $arguments): void
{
    $has = User::factory()->has(...);
    User::factory()->has(...$factories)->create();
    User::factory()->has(Post::factory(...))->create();
    User::factory()->has(Post::factory(), relation: 'articles')->create();
    User::factory()->has(Post::factory(), $relation)->create();
    Post::factory()->for($user)->create();
    User::factory()->has(Post::factory()->state(fn () => ['published' => true]))->create();
    User::factory()->has(Post::factory()->state(['published' => true])->state(['featured' => false]))->create();
    User::factory()->has(Post::factory()->draft())->create();
    User::factory()->has(Post::factory($count))->create();
    User::factory()->has(Post::factory(...$arguments))->create();
    User::factory()->has(Post::factory()->count(2, ...$arguments))->create();
}

?>
