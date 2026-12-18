<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

function makeUsers(int $count): void
{
    User::factory()->has(Post::factory(['published' => true]))->create();
    User::factory()->has(Post::factory(3, ['published' => true]))->create();
    User::factory()->has(Post::factory(state: ['published' => true], count: 3))->create();
    User::factory()->has(Post::factory(null, ['published' => true]))->create();
    User::factory()->has(Post::factory($count))->create();
    User::factory()->has(Post::factory(['published' => true])->state(['featured' => false]))->create();
    User::factory()->has(Post::factory(['published' => true, 'featured' => true])->state(['published' => false]))->create();
    User::factory()->has(Post::factory(['published' => true])->count(2))->create();
}

?>
-----
<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

function makeUsers(int $count): void
{
    User::factory()->hasPosts(['published' => true])->create();
    User::factory()->hasPosts(3, ['published' => true])->create();
    User::factory()->hasPosts(3, ['published' => true])->create();
    User::factory()->hasPosts(['published' => true])->create();
    User::factory()->hasPosts($count)->create();
    User::factory()->hasPosts(['published' => true, 'featured' => false])->create();
    User::factory()->hasPosts(['published' => false, 'featured' => true])->create();
    User::factory()->hasPosts(2, ['published' => true])->create();
}

?>
