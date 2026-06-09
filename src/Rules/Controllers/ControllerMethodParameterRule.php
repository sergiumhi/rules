<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ControllerMethodParameterRule implements Rule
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

        $errors = [];
        foreach ($node->params as $param) {
            $type = $param->type;
            if ($type === null) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Controller method %s::%s() parameter $%s must have a type.',
                        $class->getDisplayName(),
                        $node->name->name,
                        $param->var instanceof Node\Expr\Variable ? $param->var->name : '?'
                    )
                )->identifier('app.controllers.methodParameter')->build();

                continue;
            }

            if (!$type instanceof Name) {
                continue;
            }

            $typeName = $type->toString();

            if ($typeName === 'Illuminate\\Http\\Request') {
                continue;
            }

            if ($this->reflectionProvider->hasClass($typeName)) {
                $reflection = $this->reflectionProvider->getClass($typeName);
                if ($reflection->isSubclassOf('App\\Data\\BaseData\\BaseData') ||
                    $typeName === 'App\\Data\\BaseData\\BaseData') {
                    continue;
                }

                if ($reflection->isSubclassOf('App\\Services\\BaseService') ||
                    $typeName === 'App\\Services\\BaseService') {
                    continue;
                }
            }

            $errors[] = RuleErrorBuilder::message(
                sprintf(
                    'Controller method %s::%s() parameter $%s must be a BaseData subclass, BaseService subclass, or Illuminate\\Http\\Request.',
                    $class->getDisplayName(),
                    $node->name->name,
                    $param->var instanceof Node\Expr\Variable ? $param->var->name : '?'
                )
            )->identifier('app.controllers.methodParameter')->build();
        }

        return $errors;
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
