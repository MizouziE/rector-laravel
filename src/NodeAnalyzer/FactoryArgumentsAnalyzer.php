<?php

declare(strict_types=1);

namespace RectorLaravel\NodeAnalyzer;

use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Rector\DeadCode\SideEffect\SideEffectNodeDetector;
use Rector\NodeNameResolver\NodeNameResolver;
use Rector\NodeTypeResolver\NodeTypeResolver;
use Rector\PhpParser\Node\Value\ValueResolver;

final readonly class FactoryArgumentsAnalyzer
{
    public function __construct(
        private NodeNameResolver $nodeNameResolver,
        private NodeTypeResolver $nodeTypeResolver,
        private ValueResolver $valueResolver,
        private SideEffectNodeDetector $sideEffectNodeDetector,
    ) {}

    /**
     * @return list<Expr>|null
     */
    public function resolveMagicMethodArguments(string $prefix, Expr $expr): ?array
    {
        $count = null;
        $states = [];

        while ($expr instanceof MethodCall) {
            $name = $this->nodeNameResolver->getName($expr->name);

            $arg = match (true) {
                $name === 'state' => $expr->getArg('state', 0),
                $name === 'count' => $expr->getArg('count', 0),
                // times() is static, so Laravel throws away anything configured before it; that code is left alone rather than deleted
                $name === 'times' && $expr->var instanceof StaticCall && $expr->var->args === [] => $expr->getArg('count', 0),
                default => null,
            };

            if (! $arg instanceof Arg || count($expr->getArgs()) !== 1) {
                return null;
            }

            if ($name === 'state') {
                $states[] = $arg->value;
            } elseif (! $count instanceof Expr) {
                $count = $arg->value;
            } elseif (! $this->canOverride($arg->value, $count)) {
                return null;
            }

            $expr = $expr->var;
        }

        if (! $expr instanceof StaticCall) {
            return null;
        }

        $countArg = $expr->getArg('count', 0);
        $stateArg = $expr->getArg('state', 1);
        $matchedArgs = array_filter([$countArg, $stateArg]);

        if (count($matchedArgs) !== count($expr->getArgs())) {
            return null;
        }

        if ($countArg instanceof Arg && $countArg->value instanceof Array_) {
            if ($stateArg instanceof Arg) {
                return null;
            }

            [$countArg, $stateArg] = [null, $countArg];
        }

        if ($countArg instanceof Arg) {
            if (! $this->valueResolver->isNull($countArg->value) && ! $this->nodeTypeResolver->getType($countArg->value)->isInteger()->yes()) {
                return null;
            }

            if (! $count instanceof Expr) {
                $count = $countArg->value;
            } elseif (! $this->canOverride($countArg->value, $count)) {
                return null;
            }
        }

        if ($stateArg instanceof Arg) {
            $states[] = $stateArg->value;
        }

        if ($count instanceof Expr && $this->valueResolver->isNull($count)) {
            $count = null;
        }

        if ($count instanceof Expr && $prefix === 'for') {
            return null;
        }

        $arguments = $count instanceof Expr ? [$count] : [];

        if ($states === []) {
            return $arguments;
        }

        $state = $this->mergeStates(array_reverse($states));

        if (! $state instanceof Array_) {
            return null;
        }

        if ($count instanceof Expr && $this->overtakesSideEffects($count, $state)) {
            return null;
        }

        return [...$arguments, $state];
    }

    private function overtakesSideEffects(Expr $count, Array_ $state): bool
    {
        if (! $this->sideEffectNodeDetector->detect($count)) {
            return false;
        }

        $countPosition = $count->getStartFilePos();

        return array_any(
            $state->items,
            fn (ArrayItem $arrayItem): bool => $arrayItem->getStartFilePos() < $countPosition
                && $this->sideEffectNodeDetector->detect($arrayItem->value),
        );
    }

    /**
     * @param  list<Expr>  $states
     */
    private function mergeStates(array $states): ?Array_
    {
        if (count($states) === 1) {
            return $states[0] instanceof Array_ ? $states[0] : null;
        }

        $arrayItems = [];

        foreach ($states as $state) {
            if (! $state instanceof Array_) {
                return null;
            }

            foreach ($state->items as $arrayItem) {
                $key = $arrayItem->key instanceof Expr ? $this->valueResolver->getValue($arrayItem->key) : null;

                if (! is_string($key) || is_numeric($key)) {
                    return null;
                }

                if (isset($arrayItems[$key]) && ! $this->canOverride($arrayItems[$key]->value, $arrayItem->value)) {
                    return null;
                }

                $arrayItems[$key] = $arrayItem;
            }
        }

        return new Array_(array_values($arrayItems));
    }

    private function canOverride(Expr $overriddenExpr, Expr $overridingExpr): bool
    {
        return ! $this->sideEffectNodeDetector->detect($overriddenExpr)
            && ! $this->sideEffectNodeDetector->detect($overridingExpr);
    }
}
