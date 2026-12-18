<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Fixture;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source\Post;

final class Author extends Model
{
    public static function factory()
    {
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}

Author::factory()->has(Post::factory())->create();

function hasKey(Collection $collection): bool
{
    return $collection->has('posts');
}

?>
