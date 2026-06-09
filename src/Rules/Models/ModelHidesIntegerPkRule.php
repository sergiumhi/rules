<?php

namespace Sergiumhi\Rules\Rules\Models;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class ModelHidesIntegerPkRule implements Rule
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

        foreach ($node->stmts as $stmt) {
            if (!$stmt instanceof Property) {
                continue;
            }
            foreach ($stmt->props as $prop) {
                if ($prop->name->name !== 'hidden') {
                    continue;
                }
                $default = $prop->default;
                if (!$default instanceof Array_) {
                    continue;
                }
                foreach ($default->items as $item) {
                    if ($item->value instanceof String_ && $item->value->value === 'id') {
                        return [];
                    }
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf("Model %s must include 'id' in \$hidden to hide the integer primary key.", $node->name->name)
            )->identifier('app.models.hidesIntegerPk')->build(),
        ];
    }
}
