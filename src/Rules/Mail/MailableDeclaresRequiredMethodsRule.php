<?php

namespace Sergiumhi\Rules\Rules\Mail;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Class_> */
class MailableDeclaresRequiredMethodsRule implements Rule
{
    private const REQUIRED = ['envelope', 'content', 'attachments', 'headers'];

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

        $declared = [];
        foreach ($node->getMethods() as $method) {
            $declared[] = strtolower($method->name->name);
        }

        $missing = array_diff(self::REQUIRED, $declared);
        if ($missing === []) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf('Mailable %s must define the %s() method(s).', $name, implode('(), ', $missing))
            )->identifier('app.mail.missingMethod')->build(),
        ];
    }
}
