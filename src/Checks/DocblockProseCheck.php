<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\EnumCase;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocChildNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTextNode;

final readonly class DocblockProseCheck implements Check
{
    private const int MIXED_LINES = 2;

    private const string PROSE_ONLY = 'the docblock is only prose; remove it unless it explains a non-obvious why, a known limit or a safety reason.';

    private const string PROSE_MIXED = 'the text before the tags narrates the code; keep the tags and remove it unless it explains a non-obvious why, a known limit or a safety reason.';

    private DocblockParser $parser;

    public function __construct()
    {
        $this->parser = new DocblockParser;
    }

    #[Override]
    public function id(): string
    {
        return 'docblockProse';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $nodes = new NodeFinder()->find(
            $file->ast,
            static fn (Node $node): bool => $node instanceof ClassLike
                || $node instanceof ClassMethod
                || $node instanceof Function_
                || $node instanceof Property
                || $node instanceof ClassConst
                || $node instanceof EnumCase,
        );
        $violations = [];

        foreach ($nodes as $node) {
            $doc = $node->getDocComment();

            if ($doc === null) {
                continue;
            }

            $message = $this->message($this->parser->parse($doc->getText()));

            if ($message !== null) {
                $violations[] = new Violation(
                    $this->id(),
                    $file->path,
                    $node->getStartLine(),
                    $message,
                );
            }
        }

        return $violations;
    }

    private function message(PhpDocNode $docblock): ?string
    {
        $lines = $this->proseLines($docblock);

        return match (true) {
            $lines === 0 => null,
            ! $this->hasTags($docblock) => self::PROSE_ONLY,
            $lines >= self::MIXED_LINES => self::PROSE_MIXED,
            default => null,
        };
    }

    private function proseLines(PhpDocNode $docblock): int
    {
        $lines = 0;

        foreach ($docblock->children as $child) {
            if ($child instanceof PhpDocTagNode) {
                break;
            }

            if ($child instanceof PhpDocTextNode) {
                $lines += $this->textLines($child->text);
            }
        }

        return $lines;
    }

    private function textLines(string $text): int
    {
        $count = 0;

        foreach (explode("\n", $text) as $line) {
            $trimmed = trim($line);

            if ($trimmed !== '' && $trimmed !== '{@inheritDoc}') {
                $count++;
            }
        }

        return $count;
    }

    private function hasTags(PhpDocNode $docblock): bool
    {
        return array_any(
            $docblock->children,
            static fn (PhpDocChildNode $child): bool => $child instanceof PhpDocTagNode,
        );
    }
}
