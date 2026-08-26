<?php

declare(strict_types=1);

namespace RectorLaravel\NodeAnalyzer;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Rector\NodeNameResolver\NodeNameResolver;
use Rector\PhpParser\Node\Value\ValueResolver;
use RectorLaravel\ValueObject\FactoryCountAndState;

final readonly class FactoryArgumentsAnalyzer
{
    public function __construct(
        private NodeNameResolver $nodeNameResolver,
        private ValueResolver $valueResolver,
    ) {}

    public function resolveCountAndState(Expr $expr): ?FactoryCountAndState
    {
        $count = null;
        $state = null;

        while ($expr instanceof MethodCall) {
            $name = $this->nodeNameResolver->getName($expr->name);
            $args = $expr->getArgs();
            $value = $args[0]->value ?? null;

            if (count($args) !== 1 || ! $value instanceof Expr || ! in_array($name, ['times', 'count', 'state'], true)) {
                return null;
            }

            // times() is static, so it throws away the factory it was called on and everything configured on it
            if ($name === 'times' && ! $this->isBareFactoryCall($expr->var)) {
                return null;
            }

            if ($name === 'state' && ! $state instanceof Array_ && $value instanceof Array_) {
                $state = $value;
            } elseif ($name !== 'state' && ! $count instanceof Expr) {
                $count = $value;
            } else {
                return null;
            }

            $expr = $expr->var;
        }

        $factoryCountAndState = new FactoryCountAndState($count, $state);

        return $expr instanceof StaticCall
            ? $this->mergeFactoryArguments($expr, $factoryCountAndState)
            : $factoryCountAndState;
    }

    private function isBareFactoryCall(Expr $expr): bool
    {
        return $expr instanceof StaticCall
            && $this->nodeNameResolver->isName($expr->name, 'factory')
            && $expr->getArgs() === [];
    }

    /**
     * Model::factory() takes the same count and state pair as the chain, so both fold into one set of arguments.
     */
    private function mergeFactoryArguments(
        StaticCall $staticCall,
        FactoryCountAndState $factoryCountAndState,
    ): ?FactoryCountAndState {
        $args = $staticCall->getArgs();

        if ($args === []) {
            return $factoryCountAndState;
        }

        if (count($args) > 2) {
            return null;
        }

        $first = $args[0]->value;

        if ($first instanceof Array_) {
            if (count($args) !== 1) {
                return null;
            }

            $state = $this->mergeState($first, $factoryCountAndState->getState());

            return $state instanceof Array_
                ? new FactoryCountAndState($factoryCountAndState->getCount(), $state)
                : null;
        }

        if ($factoryCountAndState->getCount() instanceof Expr || ! is_numeric($this->valueResolver->getValue($first))) {
            return null;
        }

        $second = $args[1] ?? null;

        if (! $second instanceof Arg) {
            return new FactoryCountAndState($first, $factoryCountAndState->getState());
        }

        if (! $second->value instanceof Array_) {
            return null;
        }

        $state = $this->mergeState($second->value, $factoryCountAndState->getState());

        return $state instanceof Array_
            ? new FactoryCountAndState($first, $state)
            : null;
    }

    private function mergeState(Array_ $factoryState, ?Array_ $chainState): ?Array_
    {
        if (! $chainState instanceof Array_) {
            return $factoryState;
        }

        $factoryKeys = $this->resolveKeys($factoryState);
        $chainKeys = $this->resolveKeys($chainState);

        // a key given on both sides would print as a duplicate array key, so the call is left alone
        if ($factoryKeys === null || $chainKeys === null || array_intersect($factoryKeys, $chainKeys) !== []) {
            return null;
        }

        return new Array_(array_merge($factoryState->items, $chainState->items));
    }

    /**
     * @return list<bool|float|int|string>|null
     */
    private function resolveKeys(Array_ $array): ?array
    {
        $keys = [];

        foreach ($array->items as $arrayItem) {
            if (! $arrayItem->key instanceof Expr) {
                return null;
            }

            $key = $this->valueResolver->getValue($arrayItem->key);

            if (! is_scalar($key)) {
                return null;
            }

            $keys[] = $key;
        }

        return $keys;
    }
}
