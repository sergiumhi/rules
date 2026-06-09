<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ControllerMethodReturnTypeRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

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

        if (!$this->hasRouteAttribute($node->attrGroups)) {
            return [];
        }

        $returnType = $node->returnType;

        if ($returnType instanceof Identifier && $returnType->name === 'void') {
            return [];
        }

        if ($returnType instanceof Name) {
            $typeName = $returnType->toString();
            if ($this->reflectionProvider->hasClass($typeName)) {
                $reflection = $this->reflectionProvider->getClass($typeName);
                if ($reflection->isSubclassOf('App\\Data\\BaseData\\BaseData') ||
                    $typeName === 'App\\Data\\BaseData\\BaseData') {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Controller method %s::%s() must return void or a BaseData subclass.',
                    $class->getDisplayName(),
                    $node->name->name
                )
            )->identifier('app.controllers.methodReturnType')->build(),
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
