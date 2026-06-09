<?php

namespace Sergiumhi\Rules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ClassMethod> */
class ControllerPhpDocOnlyThrowsRule implements Rule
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
        if (!str_starts_with($class->getName(), 'App\\Http\\Controllers\\')) {
            return [];
        }

        if ($node->isMagic()) {
            return [];
        }

        $doc = $node->getDocComment();
        if ($doc === null) {
            return [];
        }

        $text = $doc->getText();
        $errors = [];

        if (preg_match('/@param\s/', $text) && !$this->allParamTagsAreGenericArrays($text)) {
            $errors[] = RuleErrorBuilder::message(
                sprintf(
                    'Controller method %s::%s() PHPDoc must not contain @param tags.',
                    $class->getDisplayName(),
                    $node->name->name
                )
            )->identifier('app.controllers.phpDocOnlyThrows')->build();
        }

        if (preg_match('/@return\s/', $text)) {
            $errors[] = RuleErrorBuilder::message(
                sprintf(
                    'Controller method %s::%s() PHPDoc must not contain @return tags.',
                    $class->getDisplayName(),
                    $node->name->name
                )
            )->identifier('app.controllers.phpDocOnlyThrows')->build();
        }

        return $errors;
    }

    // Allow @param only when every @param tag uses a generic array type (array<...> or list<...>)
    // that cannot be expressed in native PHP syntax.
    private function allParamTagsAreGenericArrays(string $text): bool
    {
        preg_match_all('/@param\s+(\S+)/', $text, $matches);

        if ($matches[1] === []) {
            return false;
        }

        foreach ($matches[1] as $type) {
            if (!preg_match('/(?:array<|list<)/', $type)) {
                return false;
            }
        }

        return true;
    }
}
