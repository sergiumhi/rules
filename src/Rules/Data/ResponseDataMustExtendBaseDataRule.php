<?php

namespace Sergiumhi\Rules\Rules\Data;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ResponseDataMustExtendBaseDataRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Data')) {
            return [];
        }

        $className = $node->name->name ?? '';
        if (!str_ends_with($className, 'BaseData')) {
            return [];
        }

        $fqn = $namespace . '\\' . $className;
        if ($fqn === 'App\\Data\\BaseData\\BaseData') {
            return [];
        }

        if (!$this->reflectionProvider->hasClass($fqn)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($fqn);
        if ($reflection->isSubclassOf('App\\Data\\BaseData\\BaseData')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Response data class %s must extend BaseData.', $className)
            )->identifier('app.data.responseMustExtend')->build(),
        ];
    }
}
