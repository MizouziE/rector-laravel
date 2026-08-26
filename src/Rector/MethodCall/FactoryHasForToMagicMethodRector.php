<?php

declare(strict_types=1);

namespace RectorLaravel\Rector\MethodCall;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Rector\PHPStan\ScopeFetcher;
use Rector\VersionBonding\Contract\ComposerPackageConstraintInterface;
use Rector\VersionBonding\ValueObject\ComposerPackageConstraint;
use RectorLaravel\AbstractRector;
use RectorLaravel\NodeAnalyzer\FactoryChainAnalyzer;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\FactoryHasForToMagicMethodRectorTest;
use RectorLaravel\ValueObject\FactoryMagicMethod;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * @see FactoryHasForToMagicMethodRectorTest
 */
final class FactoryHasForToMagicMethodRector extends AbstractRector implements ComposerPackageConstraintInterface
{
    public function __construct(
        private readonly FactoryChainAnalyzer $factoryChainAnalyzer,
    ) {}

    public function provideComposerPackageConstraint(): ComposerPackageConstraint
    {
        return new ComposerPackageConstraint('laravel/framework', '>=8.0');
    }

    public function getRuleDefinition(): RuleDefinition
    {
        $description = "Encapsulate simple factory ->has()/->for() relationship calls into their magic method equivalents.\n\n"
            . 'The magic methods build their factory from the model the relation returns rather than from the class '
            . 'named in the call, so a relation typed without generics is trusted to return the model the factory '
            . 'was created for.';

        return new RuleDefinition(
            $description,
            [
                new CodeSample(<<<'CODE_SAMPLE'
Product::factory()->has(Variation::factory()->times(3))->create();
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
Product::factory()->hasVariations(3)->create();
CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param  MethodCall  $node
     */
    public function refactor(Node $node): ?MethodCall
    {
        if (! $this->isNames($node->name, ['has', 'for'])) {
            return null;
        }

        $magicMethod = $this->factoryChainAnalyzer->resolveMagicMethod($node, ScopeFetcher::fetch($node));

        if (! $magicMethod instanceof FactoryMagicMethod) {
            return null;
        }

        $node->name = new Identifier($magicMethod->getName());
        $node->args = array_map(static fn (Expr $expr): Arg => new Arg($expr), $magicMethod->getArgs());

        return $node;
    }
}
