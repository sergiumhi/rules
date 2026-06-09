<?php

namespace Sergiumhi\Rules\Rules\Structure;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class NoRepositoriesRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Repositories')) {
            return [];
        }

        $name = $node->name->name ?? '';

        return [
            RuleErrorBuilder::message(
                sprintf('Repository class %s is not allowed — query models directly via #[Scope] methods in a Service.', $name)
            )->identifier('app.structure.noRepositories')->build(),
        ];
    }
}
