<?php

namespace Sergiumhi\Rules\Rules\Models;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ModelScopeHasAttributeRule implements Rule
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
        if (!$class->isSubclassOf('Illuminate\\Database\\Eloquent\\Model')) {
            return [];
        }

        if (!str_starts_with($class->getName(), 'App\\Models\\')) {
            return [];
        }

        if ($node->isPublic() || $node->isAbstract() || $node->isMagic()) {
            return [];
        }

        // Check if this looks like a scope (first param typed Builder)
        if ($node->params === []) {
            return [];
        }

        $firstParam = $node->params[0];
        $type = $firstParam->type;
        if ($type === null) {
            return [];
        }

        $typeName = $type instanceof Node\Name ? $type->toString() : '';
        if (!str_ends_with($typeName, 'Builder')) {
            return [];
        }

        // It looks like a scope — check for #[Scope] attribute
        foreach ($node->attrGroups as $attrGroup) {
            foreach ($attrGroup->attrs as $attr) {
                $name = $attr->name->toString();
                if ($name === 'Scope' || str_ends_with($name, '\\Scope')) {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Model scope method %s::%s() must have #[Scope] attribute.',
                    $class->getDisplayName(),
                    $node->name->name
                )
            )->identifier('app.models.scopeAttribute')->build(),
        ];
    }
}
