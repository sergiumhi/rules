<?php

namespace Sergiumhi\Rules\Rules\Services;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ServiceClassNameSuffixRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Services')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract() || $name === 'BaseService') {
            return [];
        }

        if (str_ends_with($name, 'Service')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Service class %s must end with "Service".', $name)
            )->identifier('app.services.nameSuffix')->build(),
        ];
    }
}
