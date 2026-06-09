<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ControllerMustExtendBaseControllerRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Http\\Controllers')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract() || $name === 'BaseController') {
            return [];
        }

        $extends = $node->extends?->toString() ?? '';
        if (str_ends_with($extends, 'BaseController')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Controller %s must extend BaseController.', $name)
            )->identifier('app.controllers.mustExtendBase')->build(),
        ];
    }
}
