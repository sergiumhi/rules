<?php

namespace Sergiumhi\Rules\Rules\Jobs;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class JobDeclaresRetryConfigRule implements Rule
{
    private const REQUIRED = ['timeout', 'tries', 'backoff'];

    public function getNodeType(): string
    {
        return Class_::class;
    }

    /** @return list<\PHPStan\Rules\IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace() ?? '';
        if (!str_starts_with($namespace, 'App\\Jobs')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract() || $name === 'BaseJob') {
            return [];
        }

        $declared = [];
        foreach ($node->getProperties() as $property) {
            foreach ($property->props as $prop) {
                $declared[] = $prop->name->name;
            }
        }

        $missing = array_diff(self::REQUIRED, $declared);
        if ($missing === []) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Job %s must declare $%s.', $name, implode(', $', $missing))
            )->identifier('app.jobs.missingRetryConfig')->build(),
        ];
    }
}
