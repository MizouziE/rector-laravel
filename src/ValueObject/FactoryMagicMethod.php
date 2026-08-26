<?php

declare(strict_types=1);

namespace RectorLaravel\ValueObject;

use PhpParser\Node\Expr;

final readonly class FactoryMagicMethod
{
    /**
     * @param  list<Expr>  $args
     */
    public function __construct(
        private string $name,
        private array $args,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return list<Expr>
     */
    public function getArgs(): array
    {
        return $this->args;
    }
}
