<?php

namespace Sergiumhi\Rules\Rules\Services;

use PhpParser\Node;
use PhpParser\Node\UseItem;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<UseItem> */
class ServiceNoControllerDependencyRule implements Rule
{
    public function getNodeType(): string
    {
        return UseItem::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Services')) {
            return [];
        }

        $imported = $node->name->toString();
        if (!str_starts_with($imported, 'App\\Http\\Controllers\\')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Services must not depend on Controller classes. Found: %s.', $imported)
            )->identifier('app.services.noControllerDependency')->build(),
        ];
    }
}
