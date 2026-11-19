<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits;

use Boquizo\PHPStanCodeLimits\Checks\DocblockParser;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;

/** @implements Rule<InClassMethodNode> */
final readonly class DocblockInheritedRule implements Rule
{
    private DocblockParser $parser;

    public function __construct()
    {
        $this->parser = new DocblockParser;
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $doc = $node->getOriginalNode()->getDocComment();
        $method = $node->getMethodReflection();
        $declaring = $method->getPrototype()->getDeclaringClass();

        if ($doc === null || $declaring->getName() === $method->getDeclaringClass()->getName()) {
            return [];
        }

        $prototype = $declaring->getMethod($method->getName(), $scope);

        $docblock = $this->parser->parse($doc->getText());
        $messages = [
            ...$this->returnMessages($docblock, $method, $prototype),
            ...$this->paramMessages($docblock, $method, $prototype),
        ];

        return array_map(
            static fn (string $message): IdentifierRuleError => RuleErrorBuilder::message($message)
                ->identifier('codeLimits.docblockInherited')
                ->line($node->getStartLine())
                ->build(),
            $messages,
        );
    }

    /**
     * @return list<string>
     */
    private function returnMessages(
        PhpDocNode $docblock,
        ExtendedMethodReflection $method,
        ExtendedMethodReflection $prototype,
    ): array {
        $tags = $docblock->getReturnTagValues();
        $own = $method->getOnlyVariant()->getPhpDocReturnType();
        $inherited = $prototype->getOnlyVariant()->getPhpDocReturnType();

        if ($tags === [] || $tags[0]->description !== '') {
            return [];
        }

        if ($inherited instanceof MixedType || ! $own->equals($inherited)) {
            return [];
        }

        return ['@return repeats the type the parent already declares; remove it.'];
    }

    /**
     * @return list<string>
     */
    private function paramMessages(
        PhpDocNode $docblock,
        ExtendedMethodReflection $method,
        ExtendedMethodReflection $prototype,
    ): array {
        $own = $method->getOnlyVariant()->getParameters();
        $inherited = $prototype->getOnlyVariant()->getParameters();
        $messages = [];

        foreach ($docblock->getParamTagValues() as $tag) {
            $name = ltrim($tag->parameterName, '$');

            if ($tag->description === '' && $this->repeats($name, $own, $inherited)) {
                $messages[] = sprintf(
                    '@param $%s repeats the type the parent already declares; remove it.',
                    $name,
                );
            }
        }

        return $messages;
    }

    /**
     * @param  list<ExtendedParameterReflection>  $own
     * @param  list<ExtendedParameterReflection>  $inherited
     */
    private function repeats(string $name, array $own, array $inherited): bool
    {
        foreach ($own as $position => $parameter) {
            $parent = $inherited[$position] ?? null;

            if ($parameter->getName() === $name && $parent !== null) {
                return ! $parent->getPhpDocType() instanceof MixedType
                    && $parameter->getPhpDocType()->equals($parent->getPhpDocType());
            }
        }

        return false;
    }
}
