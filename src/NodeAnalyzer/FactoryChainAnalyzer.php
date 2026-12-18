<?php

declare(strict_types=1);

namespace RectorLaravel\NodeAnalyzer;

use Doctrine\Inflector\Inflector;
use Doctrine\Inflector\InflectorFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Rector\NodeNameResolver\NodeNameResolver;
use RectorLaravel\ValueObject\FactoryCountAndState;
use RectorLaravel\ValueObject\FactoryMagicMethod;

final readonly class FactoryChainAnalyzer
{
    private Inflector $inflector;

    public function __construct(
        private NodeNameResolver $nodeNameResolver,
        private ModelAnalyzer $modelAnalyzer,
        private ReflectionProvider $reflectionProvider,
        private FactoryArgumentsAnalyzer $factoryArgumentsAnalyzer,
    ) {
        $this->inflector = InflectorFactory::create()->build();
    }

    public function resolveMagicMethod(MethodCall $methodCall, Scope $scope): ?FactoryMagicMethod
    {
        $prefix = $this->nodeNameResolver->getName($methodCall->name);
        $args = $methodCall->getArgs();

        if (! in_array($prefix, ['has', 'for'], true)) {
            return null;
        }

        if ($args === [] || count($args) > 2) {
            return null;
        }

        $model = $this->resolveFactoryModel($methodCall->var);
        $relatedModel = $this->resolveFactoryModel($args[0]->value);

        if ($model === null || $relatedModel === null) {
            return null;
        }

        $relation = $this->resolveRelationName($prefix, $args[1] ?? null, $model, $relatedModel);

        if ($relation === null) {
            return null;
        }

        $name = $this->resolveMagicMethodName($prefix, $relation);

        if ($name === null || ! $this->isEncapsulatableRelation($prefix, $model, $relation, $relatedModel, $scope)) {
            return null;
        }

        $factoryCountAndState = $this->factoryArgumentsAnalyzer->resolveCountAndState($args[0]->value);

        if (! $factoryCountAndState instanceof FactoryCountAndState) {
            return null;
        }

        $arguments = $this->resolveMagicMethodArguments($prefix, $factoryCountAndState);

        if ($arguments === null) {
            return null;
        }

        return new FactoryMagicMethod($name, $arguments);
    }

    /**
     * @return class-string<Model>|null
     */
    private function resolveFactoryModel(Expr $expr): ?string
    {
        while ($expr instanceof MethodCall) {
            $expr = $expr->var;
        }

        if (! $expr instanceof StaticCall || ! $this->nodeNameResolver->isName($expr->name, 'factory')) {
            return null;
        }

        $className = $this->nodeNameResolver->getName($expr->class);

        if ($className === null || ! $this->reflectionProvider->hasClass($className)) {
            return null;
        }

        if (! $this->reflectionProvider->getClass($className)->is(Model::class)) {
            return null;
        }

        /** @var class-string<Model> $className */
        return $className;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function resolveRelationName(string $prefix, ?Arg $relationArg, string $model, string $relatedModel): ?string
    {
        // a hand written relation name is taken as is by the framework, but only a literal one can be read here
        if ($relationArg instanceof Arg) {
            return $relationArg->value instanceof String_ ? $relationArg->value->value : null;
        }

        $basename = $this->nodeNameResolver->getShortName($relatedModel);

        if ($prefix === 'for') {
            return $this->inflector->camelize($basename);
        }

        $guess = $this->inflector->camelize($this->inflector->pluralize($basename));

        // the framework probes the guess with method_exists(), which an @method annotation does not satisfy
        return $this->reflectionProvider->getClass($model)->hasNativeMethod($guess)
            ? $guess
            : $this->inflector->singularize($guess);
    }

    /**
     * The framework reads the relation back off the method name with Str::camel(), so a name not surviving the round
     * trip would reach a different relation, or none at all.
     */
    private function resolveMagicMethodName(string $prefix, string $relation): ?string
    {
        $suffix = ucfirst($relation);

        return $this->inflector->camelize($suffix) === $relation ? $prefix . $suffix : null;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function isEncapsulatableRelation(
        string $prefix,
        string $model,
        string $relation,
        string $relatedModel,
        Scope $scope,
    ): bool {
        $relationType = $this->modelAnalyzer->getRelationshipType($model, $relation, $scope);

        if (! $relationType instanceof Type) {
            return false;
        }

        $reachable = match ($prefix) {
            // MorphTo resolves its related model from the record, leaving the magic method nothing to build
            'for' => $this->isRelation(BelongsTo::class, $relationType)
                && ! $this->isRelation(MorphTo::class, $relationType),
            // any other relationship is left alone, because creating through it is a no-op
            'has' => $this->isRelation(HasOneOrMany::class, $relationType)
                || $this->isRelation(BelongsToMany::class, $relationType),
            default => false,
        };

        return $reachable && $this->relatesTo($relationType, $relatedModel);
    }

    /**
     * The magic method builds its factory from the model the relation returns, so a relation naming a different one
     * would swap out the model being created.
     */
    private function relatesTo(Type $relationType, string $relatedModel): bool
    {
        $declaredRelated = $relationType->getTemplateType(Relation::class, 'TRelatedModel');

        // relations are commonly typed without generics, leaving nothing to check against
        if ((new ObjectType(Model::class))->isSuperTypeOf($declaredRelated)->no()) {
            return true;
        }

        return $declaredRelated->isSuperTypeOf(new ObjectType($relatedModel))->yes();
    }

    /**
     * @param  class-string  $relationClass
     */
    private function isRelation(string $relationClass, Type $relationType): bool
    {
        return (new ObjectType($relationClass))->isSuperTypeOf($relationType)->yes();
    }

    /**
     * @return list<Expr>|null
     */
    private function resolveMagicMethodArguments(string $prefix, FactoryCountAndState $factoryCountAndState): ?array
    {
        $count = $factoryCountAndState->getCount();
        $state = $factoryCountAndState->getState();

        if ($prefix === 'for') {
            // forX() hands its argument to state(), leaving no way to carry a count over
            if ($count instanceof Expr) {
                return null;
            }

            return $state instanceof Array_ ? [$state] : [];
        }

        $arguments = [];

        if ($count instanceof Expr) {
            $arguments[] = $count;
        }

        if ($state instanceof Array_) {
            $arguments[] = $state;
        }

        return $arguments;
    }
}
