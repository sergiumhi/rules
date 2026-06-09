<?php

namespace Sergiumhi\Rules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class MethodLineLimitRule implements Rule
{
    public function __construct(
        private readonly string $namespacePrefix,
        private readonly int $maxLines,
    ) {}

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

        if (!str_starts_with($scope->getClassReflection()->getName(), $this->namespacePrefix)) {
            return [];
        }

        // Abstract / interface methods have no body to measure.
        if ($node->stmts === null) {
            return [];
        }

        $lines = $node->getEndLine() - $node->getStartLine() + 1;
        if ($lines <= $this->maxLines) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Method %s() spans %d lines (max %d) — extract the logic into smaller methods%s.',
                    $node->name->name,
                    $lines,
                    $this->maxLines,
                    str_starts_with($this->namespacePrefix, 'App\\Http\\Controllers') ? ' or move it into the service' : ''
                )
            )->identifier('app.method.tooLong')->line($node->getStartLine())->build(),
        ];
    }
}
