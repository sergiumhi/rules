<?php

namespace Sergiumhi\Rules\Rules\Services;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ServiceMustExtendBaseServiceRule implements Rule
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
        if (!str_starts_with($namespace, 'App\\Services')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract() || $name === 'BaseService') {
            return [];
        }

        $fqn = $namespace . '\\' . $name;
        if (!$this->reflectionProvider->hasClass($fqn)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($fqn);
        if ($reflection->isSubclassOf('App\\Services\\BaseService')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Service class %s must extend BaseService.', $name)
            )->identifier('app.services.mustExtendBase')->build(),
        ];
    }
}
