<?php

declare(strict_types=1);

namespace RectorLaravel\NodeAnalyzer;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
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

            if (! $arg instanceof Arg || count($expr->getArgs()) !== 1) {
                return null;
            }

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

    private function mergeFactoryArguments(
        StaticCall $staticCall,
        FactoryCountAndState $factoryCountAndState,
    ): ?FactoryCountAndState {
        $countArg = $staticCall->getArg('count', 0);
        $stateArg = $staticCall->getArg('state', 1);
        $matchedArgs = array_filter([$countArg, $stateArg]);

        if ($staticCall->isFirstClassCallable() || count($matchedArgs) !== count($staticCall->getArgs())) {
            return null;
        }

        if ($countArg instanceof Arg && $countArg->value instanceof Array_) {
            if ($stateArg instanceof Arg) {
                return null;
            }

            [$countArg, $stateArg] = [null, $countArg];
        }

        if ($countArg instanceof Arg && $this->valueResolver->isNull($countArg->value)) {
            $countArg = null;
        }

        $count = $factoryCountAndState->getCount();
        $state = $factoryCountAndState->getState();

        if ($countArg instanceof Arg) {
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
