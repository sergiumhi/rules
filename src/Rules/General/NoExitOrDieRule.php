<?php

namespace Sergiumhi\Rules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Expr\Exit_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Exit_> */
class NoExitOrDieRule implements Rule
{
    public function getNodeType(): string
    {
        return Exit_::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message('die()/exit() must not be used.')
                ->identifier('app.general.noExitOrDie')
                ->build(),
        ];
    }
}
