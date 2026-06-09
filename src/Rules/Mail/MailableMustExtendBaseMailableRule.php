<?php

namespace Sergiumhi\Rules\Rules\Mail;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class MailableMustExtendBaseMailableRule implements Rule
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
        if (!str_starts_with($namespace, 'App\\Mail')) {
            return [];
        }

        $name = $node->name->name ?? '';
        if ($node->isAbstract() || $name === 'BaseMailable') {
            return [];
        }

        $fqn = $namespace . '\\' . $name;
        if (!$this->reflectionProvider->hasClass($fqn)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($fqn);
        if ($reflection->isSubclassOf('App\\Mail\\BaseMailable')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Mailable %s must extend BaseMailable.', $name)
            )->identifier('app.mail.mustExtendBase')->build(),
        ];
    }
}
