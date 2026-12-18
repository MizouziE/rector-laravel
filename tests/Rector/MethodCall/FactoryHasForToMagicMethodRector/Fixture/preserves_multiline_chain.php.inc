<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

User::factory()
    ->has(Post::factory())
    ->create();

User::factory()->has(Post::factory())
    ->create();

User::factory()
    ->has(Post::factory(3, [
        'published' => true,
        'featured' => false,
    ]))
    ->create();

function makeUser()
{
    return User::factory()
        ->hasRoles()
        ->has(Post::factory(3, ['published' => true]))
        ->create();
}

?>
-----
<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\User;

User::factory()
    ->hasPosts()
    ->create();

User::factory()->hasPosts()
    ->create();

User::factory()
    ->hasPosts(3, [
        'published' => true,
        'featured' => false,
    ])
    ->create();

function makeUser()
{
    return User::factory()
        ->hasRoles()
        ->hasPosts(3, ['published' => true])
        ->create();
}

?>
