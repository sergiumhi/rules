<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<StaticCall> */
class ControllerNoEloquentCallRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return StaticCall::class;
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

        if (!$node->class instanceof Name) {
            return [];
        }

        $calleeClass = $node->class->toString();
        if (!$this->reflectionProvider->hasClass($calleeClass)) {
            return [];
        }

        $calleeReflection = $this->reflectionProvider->getClass($calleeClass);
        if (!$calleeReflection->isSubclassOf('Illuminate\\Database\\Eloquent\\Model')) {
            return [];
        }

        $methodName = $node->name instanceof Identifier ? $node->name->name : '??';

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Controllers must not call Eloquent directly (%s::%s()). Move DB logic to a Service.',
                    class_basename($calleeClass),
                    $methodName
                )
            )->identifier('app.controllers.noEloquent')->build(),
        ];
    }
}
