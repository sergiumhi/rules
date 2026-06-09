<?php

namespace Sergiumhi\Rules\Rules\Enum;

use PhpParser\Node;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Enum_> */
class StringEnumCasesAlphabeticalRule implements Rule
{
    public function getNodeType(): string
    {
        return Enum_::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->scalarType?->name !== 'string') {
            return [];
        }

        /** @var list<string> $names */
        $names = [];
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof EnumCase) {
                $names[] = $stmt->name->name;
            }
        }

        $errors = [];
        for ($i = 1, $count = count($names); $i < $count; $i++) {
            if (strcmp($names[$i - 1], $names[$i]) > 0) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'String enum cases must be declared in alphabetical order: "%s" should be declared before "%s".',
                        $names[$i],
                        $names[$i - 1]
                    )
                )->identifier('app.enum.casesAlphabetical')->build();
            }
        }

        return $errors;
    }
}
