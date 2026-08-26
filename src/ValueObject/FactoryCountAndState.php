<?php

declare(strict_types=1);

namespace RectorLaravel\ValueObject;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;

final readonly class FactoryCountAndState
{
    public function __construct(
        private ?Expr $countExpr = null,
        private ?Array_ $stateArray = null,
    ) {}

    public function getCount(): ?Expr
    {
        return $this->countExpr;
    }

    public function getState(): ?Array_
    {
        return $this->stateArray;
    }
}
