<?php

namespace Sergiumhi\Rules\Rules\Jobs;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class JobMustImplementShouldQueueRule implements Rule
{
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

        foreach ($node->implements as $interface) {
            $interfaceName = $interface->toString();
            if ($interfaceName === 'ShouldQueue' || str_ends_with($interfaceName, '\\ShouldQueue')) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Job %s must implement ShouldQueue.', $name)
            )->identifier('app.jobs.mustImplementShouldQueue')->build(),
        ];
    }
}
