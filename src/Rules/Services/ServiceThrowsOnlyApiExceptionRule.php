<?php

namespace Sergiumhi\Rules\Rules\Services;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Throw_> */
class ServiceThrowsOnlyApiExceptionRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return Throw_::class;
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

        // Only check "throw new X()" — skip re-throws ("throw $e")
        if (!$node->expr instanceof New_) {
            return [];
        }

        $new = $node->expr;
        if (!$new->class instanceof Name) {
            return [];
        }

        $exceptionClass = $new->class->toString();
        if ($exceptionClass === 'App\\Exceptions\\ApiException') {
            return [];
        }

        if ($this->reflectionProvider->hasClass($exceptionClass)) {
            $reflection = $this->reflectionProvider->getClass($exceptionClass);
            if ($reflection->isSubclassOf('App\\Exceptions\\ApiException')) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Services must only throw ApiException, not %s.',
                    class_basename($exceptionClass)
                )
            )->identifier('app.services.throwsOnlyApiException')->build(),
        ];
    }
}
