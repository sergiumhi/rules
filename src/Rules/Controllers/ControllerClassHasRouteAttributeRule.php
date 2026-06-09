<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ControllerClassHasRouteAttributeRule implements Rule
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

        if ($this->hasRouteAttribute($node->attrGroups)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Controller %s must declare a class-level #[Route] attribute.', $name)
            )->identifier('app.controllers.classRoute')->build(),
        ];
    }

    /** @param \PhpParser\Node\AttributeGroup[] $attrGroups */
    private function hasRouteAttribute(array $attrGroups): bool
    {
        foreach ($attrGroups as $group) {
            foreach ($group->attrs as $attr) {
                $name = $attr->name->toString();
                if ($name === 'Route' || str_ends_with($name, '\\Route')) {
                    return true;
                }
            }
        }

        return false;
    }
}
