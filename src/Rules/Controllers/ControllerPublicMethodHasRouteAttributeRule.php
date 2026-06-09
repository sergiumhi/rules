<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ControllerPublicMethodHasRouteAttributeRule implements Rule
{
    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$scope->isInClass()) {
            return [];
        }

        $class = $scope->getClassReflection();
        if (!str_starts_with($class->getName(), 'App\\Http\\Controllers\\')) {
            return [];
        }

        if (!$node->isPublic() || $node->isMagic()) {
            return [];
        }

        if ($this->hasRouteAttribute($node->attrGroups)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Public controller method %s::%s() must declare a #[Route] attribute.',
                    $class->getDisplayName(),
                    $node->name->name
                )
            )->identifier('app.controllers.methodRoute')->build(),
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
