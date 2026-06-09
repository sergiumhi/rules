<?php

namespace Sergiumhi\Rules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Closure> */
class ClosureShouldBeStaticRule implements Rule
{
    public function getNodeType(): string
    {
        return Closure::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->static) {
            return [];
        }

        $finder = new NodeFinder;

        $usesThis = $finder->findFirst($node->stmts, static function (Node $n): bool {
            return $n instanceof Variable && $n->name === 'this';
        });

        if ($usesThis !== null) {
            return [];
        }

        // Check `use (&$this)` or `use ($this)` bindings
        foreach ($node->uses as $use) {
            if ($use->var->name === 'this') {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message('Closure does not use $this and should be declared static.')
                ->identifier('app.closure.shouldBeStatic')
                ->build(),
        ];
    }
}
