<?php

declare(strict_types=1);

namespace RectorLaravel\Rector\MethodCall;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PHPStan\ScopeFetcher;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;
use Rector\VersionBonding\Contract\ComposerPackageConstraintInterface;
use Rector\VersionBonding\ValueObject\ComposerPackageConstraint;
use RectorLaravel\AbstractRector;
use RectorLaravel\NodeAnalyzer\FactoryChainAnalyzer;
use RectorLaravel\Tests\Rector\MethodCall\FactoryHasForToMagicMethodRector\FactoryHasForToMagicMethodRectorTest;
use RectorLaravel\ValueObject\FactoryMagicMethod;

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
                new CodeSample(
                    <<<'CODE_SAMPLE'
User::factory()->has(Post::factory()->count(3))->create();
Post::factory()->for(User::factory()->state(['name' => 'Taylor']))->create();
CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
User::factory()->hasPosts(3)->create();
Post::factory()->forUser(['name' => 'Taylor'])->create();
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
        if ($this->shouldSkip($node)) {
            return null;
        }

        $magicMethod = $this->factoryChainAnalyzer->resolveMagicMethod($node, ScopeFetcher::fetch($node));

        if (! $magicMethod instanceof FactoryMagicMethod) {
            return null;
        }

        // a call losing or gaining arguments is printed afresh, which would pull it up onto the line before
        if ($node->name->getStartLine() > $node->var->getEndLine()) {
            $node->setAttribute(AttributeKey::NEWLINE_ON_FLUENT_CALL, true);
        }

        foreach ($magicMethod->getArgs() as $expr) {
            if ($expr instanceof Array_ && $expr->getStartLine() !== $expr->getEndLine()) {
                $expr->setAttribute(AttributeKey::NEWLINED_ARRAY_PRINT, true);
            }
        }

        $node->name = new Identifier($magicMethod->getName());
        $node->args = array_map(static fn (Expr $expr): Arg => new Arg($expr), $magicMethod->getArgs());

        return $node;
    }

    private function shouldSkip(MethodCall $methodCall): bool
    {
        if (! $this->isNames($methodCall->name, ['has', 'for']) || $methodCall->isFirstClassCallable()) {
            return true;
        }

        $factoryArg = $methodCall->getArg('factory', 0);

        // getArg() cannot match a spread or an unknown name, so the call must hold nothing besides what it matched
        return ! $factoryArg instanceof Arg
            || count(array_filter([$factoryArg, $methodCall->getArg('relationship', 1)])) !== count($methodCall->getArgs());
    }
}
