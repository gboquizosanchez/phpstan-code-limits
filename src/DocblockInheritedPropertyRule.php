<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits;

use Boquizo\PHPStanCodeLimits\Checks\DocblockParser;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;

/** @implements Rule<ClassPropertyNode> */
final readonly class DocblockInheritedPropertyRule implements Rule
{
    private DocblockParser $parser;

    public function __construct()
    {
        $this->parser = new DocblockParser;
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $this->repeatsParent($node, $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message('@var repeats the type the parent already declares; remove it.')
                ->identifier('codeLimits.docblockInherited')
                ->line($node->getStartLine())
                ->build(),
        ];
    }

    private function repeatsParent(
        ClassPropertyNode $node,
        Scope $scope,
    ): bool {
        $phpDoc = $node->getPhpDoc();
        $parent = $node->getClassReflection()->getParentClass();
        $own = $node->getPhpDocType();

        if ($phpDoc === null || ! $parent instanceof ClassReflection || ! $own instanceof Type) {
            return false;
        }

        if (! $parent->hasInstanceProperty($node->getName())) {
            return false;
        }

        $tags = $this->parser->parse($phpDoc)->getVarTagValues();
        $inherited = $parent->getInstanceProperty($node->getName(), $scope);

        return $tags !== []
            && $tags[0]->description === ''
            && $inherited->hasPhpDocType()
            && $own->equals($inherited->getPhpDocType());
    }
}
