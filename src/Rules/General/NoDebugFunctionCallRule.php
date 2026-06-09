<?php

namespace Sergiumhi\Rules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FuncCall> */
class NoDebugFunctionCallRule implements Rule
{
    private const FORBIDDEN = ['var_dump', 'var_export', 'print_r', 'dd', 'dump'];

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Name) {
            return [];
        }

        $function = strtolower($node->name->toString());
        if (!in_array($function, self::FORBIDDEN, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Debug function %s() must not be left in the code.', $function)
            )->identifier('app.general.noDebugCall')->build(),
        ];
    }
}
