<?php

namespace Sergiumhi\Rules\Rules\Models;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\TraitUse;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class HasPublicIdRequiresPrefixRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->usesHasPublicId($node)) {
            return [];
        }

        foreach ($node->stmts as $stmt) {
            if (!$stmt instanceof Property) {
                continue;
            }
            foreach ($stmt->props as $prop) {
                if ($prop->name->name === 'publicIDPrefix') {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Class %s uses HasPublicId but does not declare protected string $publicIDPrefix.',
                    $node->name->name ?? 'unknown'
                )
            )->identifier('app.models.hasPublicIdPrefix')->build(),
        ];
    }

    private function usesHasPublicId(Class_ $node): bool
    {
        foreach ($node->stmts as $stmt) {
            if (!$stmt instanceof TraitUse) {
                continue;
            }
            foreach ($stmt->traits as $trait) {
                $name = $trait->toString();
                if ($name === 'HasPublicId' || str_ends_with($name, '\\HasPublicId')) {
                    return true;
                }
            }
        }

        return false;
    }
}
