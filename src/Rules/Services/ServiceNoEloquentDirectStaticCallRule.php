<?php

namespace Sergiumhi\Rules\Rules\Services;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<StaticCall> */
class ServiceNoEloquentDirectStaticCallRule implements Rule
{
    private const FORBIDDEN_METHODS = [
        'where', 'orWhere', 'whereIn', 'whereNotIn', 'whereNull', 'whereNotNull',
        'find', 'findOrFail', 'first', 'firstOrFail', 'all', 'get',
        'orderBy', 'orderByDesc', 'latest', 'oldest',
        'limit', 'take', 'skip', 'offset',
        'select', 'addSelect', 'with', 'without',
        'has', 'whereHas', 'doesntHave', 'whereDoesntHave',
        'join', 'leftJoin', 'rightJoin', 'crossJoin',
        'groupBy', 'having', 'pluck', 'count', 'sum', 'avg', 'average', 'max', 'min',
        'exists', 'doesntExist', 'paginate', 'simplePaginate', 'cursorPaginate',
    ];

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
        if (!str_starts_with($class->getName(), 'App\\Services\\')) {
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

        $methodName = $node->name instanceof Identifier ? $node->name->name : null;
        if ($methodName === null || !in_array($methodName, self::FORBIDDEN_METHODS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Use %s::query()->%s(...) instead of calling %s::%s() directly.',
                    class_basename($calleeClass),
                    $methodName,
                    class_basename($calleeClass),
                    $methodName
                )
            )->identifier('app.services.noEloquentStaticCall')->build(),
        ];
    }
}
