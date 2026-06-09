<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ControllerConstructorOnlyServicesRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name->name !== '__construct') {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $class = $scope->getClassReflection();
        if (!str_starts_with($class->getName(), 'App\\Http\\Controllers\\')) {
            return [];
        }

        $errors = [];
        foreach ($node->params as $param) {
            $paramName = $param->var instanceof Node\Expr\Variable ? (string)$param->var->name : '?';

            $isPrivate = ($param->flags & Modifiers::PRIVATE) !== 0;
            $isReadonly = ($param->flags & Modifiers::READONLY) !== 0;

            if (!$isPrivate || !$isReadonly) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Controller constructor parameter $%s must be private readonly.',
                        $paramName
                    )
                )->identifier('app.controllers.constructorServices')->build();

                continue;
            }

            $type = $param->type;
            if (!$type instanceof Name) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Controller constructor parameter $%s must be typed to an App\\Services\\* class.',
                        $paramName
                    )
                )->identifier('app.controllers.constructorServices')->build();

                continue;
            }

            $typeName = $type->toString();
            $isBaseService = false;
            if ($this->reflectionProvider->hasClass($typeName)) {
                $reflection = $this->reflectionProvider->getClass($typeName);
                $isBaseService = $typeName === 'App\\Services\\BaseService' ||
                    $reflection->isSubclassOf('App\\Services\\BaseService');
            }

            if (!$isBaseService) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Controller constructor parameter $%s must be a BaseService subclass, got %s.',
                        $paramName,
                        class_basename($typeName)
                    )
                )->identifier('app.controllers.constructorServices')->build();
            }
        }

        return $errors;
    }
}
