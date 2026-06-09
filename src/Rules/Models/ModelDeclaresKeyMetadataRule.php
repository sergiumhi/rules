<?php

namespace Sergiumhi\Rules\Rules\Models;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ModelDeclaresKeyMetadataRule implements Rule
{
    private const REQUIRED = ['primaryKey', 'keyType', 'incrementing', 'table'];

    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if ($namespace !== 'App\\Models') {
            return [];
        }

        if ($node->isAbstract()) {
            return [];
        }

        $fqn = $namespace . '\\' . ($node->name->name ?? '');
        if (!$this->reflectionProvider->hasClass($fqn)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($fqn);
        if (!$reflection->isSubclassOf('Illuminate\\Database\\Eloquent\\Model')) {
            return [];
        }

        // Skip models extending vendor base classes (workflow, etc.)
        $parentFqn = $node->extends?->toString() ?? '';
        if ($parentFqn !== '' && !str_starts_with($parentFqn, 'Illuminate\\') && !str_starts_with($parentFqn, 'App\\')) {
            return [];
        }

        $declared = [];
        foreach ($node->stmts as $stmt) {
            if (!$stmt instanceof Property) {
                continue;
            }
            foreach ($stmt->props as $prop) {
                $declared[] = $prop->name->name;
            }
        }

        $errors = [];
        foreach (self::REQUIRED as $required) {
            if (!in_array($required, $declared, true)) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf('Model %s must explicitly declare $%s.', $node->name->name, $required)
                )->identifier('app.models.keyMetadata')->build();
            }
        }

        return $errors;
    }
}
