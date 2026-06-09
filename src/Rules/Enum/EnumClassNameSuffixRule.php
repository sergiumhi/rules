<?php

namespace Sergiumhi\Rules\Rules\Enum;

use PhpParser\Node;
use PhpParser\Node\Stmt\Enum_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Enum_> */
class EnumClassNameSuffixRule implements Rule
{
    public function getNodeType(): string
    {
        return Enum_::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Enum')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if (str_ends_with($name, 'Enum')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Enum class %s must end with "Enum".', $name)
            )->identifier('app.enum.nameSuffix')->build(),
        ];
    }
}
