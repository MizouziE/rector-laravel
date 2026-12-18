<?php

namespace RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\Source;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    use HasFactory;

    /**
     * @return HasMany<Person, Team>
     */
    public function people()
    {
        return $this->hasMany(Person::class);
    }

    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    public function posts(): Builder
    {
        return Post::query()->where('team_id', $this->id);
    }
}
