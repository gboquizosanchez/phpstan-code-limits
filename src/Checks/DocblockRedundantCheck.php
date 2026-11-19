<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTextNode;

final readonly class DocblockRedundantCheck implements Check
{
    private const array FILLER = [
        'a',
        'an',
        'the',
        'of',
        'this',
        'that',
        'it',
        'is',
        'for',
        'to',
        'and',
        'or',
        'in',
        'on',
        'return',
    ];

    private DocblockParser $parser;

    public function __construct()
    {
        $this->parser = new DocblockParser;
    }

    #[Override]
    public function id(): string
    {
        return 'docblockRedundant';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $nodes = new NodeFinder()->find(
            $file->ast,
            static fn (Node $node): bool => $node instanceof ClassMethod
                || $node instanceof Function_
                || $node instanceof Property
                || $node instanceof ClassConst,
        );
        $violations = [];

        foreach ($nodes as $node) {
            $doc = $node->getDocComment();

            if ($doc === null) {
                continue;
            }

            $docblock = $this->parser->parse($doc->getText());
            $declaration = new DocumentedDeclaration(
                $file,
                $node,
                $docblock,
                $doc->getStartLine(),
            );

            array_push($violations, ...$this->problems($declaration));
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function problems(DocumentedDeclaration $declaration): array
    {
        return [
            ...$this->returnProblems($declaration),
            ...$this->paramProblems($declaration),
            ...$this->varProblems($declaration),
            ...$this->throwsProblems($declaration),
            ...$this->descriptionProblems($declaration),
        ];
    }

    /**
     * @return list<Violation>
     */
    private function returnProblems(DocumentedDeclaration $declaration): array
    {
        $native = $declaration->typeText($declaration->returnType());
        $violations = [];

        foreach ($declaration->docblock->getReturnTagValues() as $tag) {
            if ($tag->description === '' && NativeTypes::same((string) $tag->type, $native)) {
                $violations[] = $declaration->violation(
                    $this->id(),
                    $tag,
                    '@return repeats the native return type; remove it.',
                );
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function paramProblems(DocumentedDeclaration $declaration): array
    {
        $node = $declaration->node;

        if (! $node instanceof FunctionLike) {
            return [];
        }

        $natives = [];

        foreach ($node->getParams() as $param) {
            if ($param->var instanceof Variable && is_string($param->var->name)) {
                $natives[$param->var->name] = $declaration->typeText($param->type);
            }
        }

        $violations = [];

        foreach ($declaration->docblock->getParamTagValues() as $tag) {
            $native = $natives[ltrim($tag->parameterName, '$')] ?? '';

            if ($tag->description === '' && NativeTypes::same((string) $tag->type, $native)) {
                $violations[] = $declaration->violation(
                    $this->id(),
                    $tag,
                    sprintf(
                        '@param %s repeats the native type; remove it.',
                        $tag->parameterName,
                    ),
                );
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function varProblems(DocumentedDeclaration $declaration): array
    {
        $native = $declaration->typeText($declaration->declaredType());
        $violations = [];

        foreach ($declaration->docblock->getVarTagValues() as $tag) {
            if ($tag->description === '' && NativeTypes::same((string) $tag->type, $native)) {
                $violations[] = $declaration->violation(
                    $this->id(),
                    $tag,
                    '@var repeats the native type; remove it.',
                );
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function throwsProblems(DocumentedDeclaration $declaration): array
    {
        $seen = [];
        $violations = [];

        foreach ($declaration->docblock->getThrowsTagValues() as $tag) {
            $name = NativeTypes::normalize((string) $tag->type);
            $message = null;

            if ($name === 'throwable') {
                $message = '@throws Throwable says nothing, any code can throw it; remove it.';
            }

            if (isset($seen[$name])) {
                $message = sprintf(
                    '@throws %s is written twice; remove one.',
                    $tag->type,
                );
            }

            $seen[$name] = true;

            if ($message !== null && $tag->description === '') {
                $violations[] = $declaration->violation($this->id(), $tag, $message);
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function descriptionProblems(
        DocumentedDeclaration $declaration,
    ): array {
        $summary = $this->summary($declaration);

        if (! $summary instanceof PhpDocTextNode) {
            return [];
        }

        $words = $this->words($summary->text);
        $nameWords = $this->words($this->nameOf($declaration->node));

        if ($words === [] || array_diff($words, $nameWords) !== []) {
            return [];
        }

        return [
            $declaration->violation(
                $this->id(),
                $summary,
                'the description only repeats the name; remove it.',
            ),
        ];
    }

    private function summary(
        DocumentedDeclaration $declaration,
    ): ?PhpDocTextNode {
        $summary = null;
        $count = 0;

        foreach ($declaration->docblock->children as $child) {
            if ($child instanceof PhpDocTextNode && trim($child->text) !== '') {
                $summary = $child;
                $count++;
            }
        }

        if ($count === 1) {
            return $summary;
        }

        return null;
    }

    private function nameOf(Node $node): string
    {
        return match (true) {
            $node instanceof ClassMethod,
            $node instanceof Function_ => $node->name->toString(),
            $node instanceof Property => $node->props[0]->name->toString(),
            $node instanceof ClassConst => $node->consts[0]->name->toString(),
            default => '',
        };
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        $spaced = preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $text) ?? $text;
        $parts = preg_split('/[^A-Za-z]+/', mb_strtolower($spaced), -1, PREG_SPLIT_NO_EMPTY);

        if ($parts === false) {
            return [];
        }

        $words = [];

        foreach ($parts as $part) {
            $word = preg_replace('/s$/', '', $part) ?? $part;

            if (! in_array($part, self::FILLER, true) && ! in_array($word, self::FILLER, true)) {
                $words[] = $word;
            }
        }

        return $words;
    }
}
