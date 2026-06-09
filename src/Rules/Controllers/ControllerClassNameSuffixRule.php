<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ControllerClassNameSuffixRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Http\\Controllers')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract()) {
            return [];
        }

        if (str_ends_with($name, 'Controller')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Controller class %s must end with "Controller".', $name)
            )->identifier('app.controllers.nameSuffix')->build(),
        ];
    }
}
