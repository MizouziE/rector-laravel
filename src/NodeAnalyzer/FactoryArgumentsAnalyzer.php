<?php

declare(strict_types=1);

namespace RectorLaravel\NodeAnalyzer;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Rector\NodeNameResolver\NodeNameResolver;
use Rector\NodeTypeResolver\NodeTypeResolver;
use Rector\PhpParser\Node\Value\ValueResolver;
use RectorLaravel\ValueObject\FactoryCountAndState;

final readonly class FactoryArgumentsAnalyzer
{
    public function __construct(
        private NodeNameResolver $nodeNameResolver,
        private NodeTypeResolver $nodeTypeResolver,
        private ValueResolver $valueResolver,
    ) {}

    public function resolveCountAndState(Expr $expr): ?FactoryCountAndState
    {
        $count = null;
        $state = null;

        while ($expr instanceof MethodCall) {
            $arg = match ($this->nodeNameResolver->getName($expr->name)) {
                'count', 'times' => $expr->getArg('count', 0),
                'state' => $expr->getArg('state', 0),
                default => null,
            };

            // getArg() cannot match a spread or an unknown name, so the call must hold nothing besides what it matched
            if (! $arg instanceof Arg || count($expr->getArgs()) !== 1) {
                return null;
            }

            // times() is static, so it throws away the factory it was called on and everything configured on it
            if ($this->nodeNameResolver->isName($expr->name, 'times') && ! $this->isBareFactoryCall($expr->var)) {
                return null;
            }

            if ($this->nodeNameResolver->isName($expr->name, 'state')) {
                if ($state instanceof Array_ || ! $arg->value instanceof Array_) {
                    return null;
                }

                $state = $arg->value;
            } elseif ($count instanceof Expr) {
                return null;
            } else {
                $count = $arg->value;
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
            && $expr->args === [];
    }

    /**
     * Model::factory() takes the same count and state pair as the chain, so both fold into one set of arguments.
     */
    private function mergeFactoryArguments(
        StaticCall $staticCall,
        FactoryCountAndState $factoryCountAndState,
    ): ?FactoryCountAndState {
        $countArg = $staticCall->getArg('count', 0);
        $stateArg = $staticCall->getArg('state', 1);

        if ($staticCall->isFirstClassCallable() || count(array_filter([$countArg, $stateArg])) !== count($staticCall->getArgs())) {
            return null;
        }

        // an array given as the count is taken as the state, and the state argument is then ignored by the framework
        if ($countArg instanceof Arg && $countArg->value instanceof Array_) {
            if ($stateArg instanceof Arg) {
                return null;
            }

            [$countArg, $stateArg] = [null, $countArg];
        }

        // a null count is the default, so there is nothing to carry over
        if ($countArg instanceof Arg && $countArg->value instanceof ConstFetch && $this->nodeNameResolver->isName($countArg->value, 'null')) {
            $countArg = null;
        }

        $count = $factoryCountAndState->getCount();
        $state = $factoryCountAndState->getState();

        if ($countArg instanceof Arg) {
            // read the way FactoryCountAndStateToMethodCallsRector reads it, so the outcome is the same whichever runs first
            if ($count instanceof Expr || ! $this->nodeTypeResolver->getType($countArg->value)->isInteger()->yes()) {
                return null;
            }

            $count = $countArg->value;
        }

        if ($stateArg instanceof Arg) {
            if (! $stateArg->value instanceof Array_) {
                return null;
            }

            $state = $this->mergeState($stateArg->value, $state);

            if (! $state instanceof Array_) {
                return null;
            }
        }

        return new FactoryCountAndState($count, $state);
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
