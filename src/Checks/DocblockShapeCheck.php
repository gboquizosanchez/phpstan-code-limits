<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PhpToken;

final readonly class DocblockShapeCheck implements Check
{
    private const int MAX_INLINE_KEYS = 3;

    private DocblockParser $parser;

    public function __construct(
        private int $limit = 80,
    ) {
        $this->parser = new DocblockParser;
    }

    #[Override]
    public function id(): string
    {
        return 'docblockShape';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $violations = [];

        foreach (PhpToken::tokenize($file->code) as $token) {
            if ($token->id === T_DOC_COMMENT) {
                array_push($violations, ...$this->inDocblock($file, $token));
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function inDocblock(SourceFile $file, PhpToken $token): array
    {
        $lines = explode("\n", $token->text);
        $shapes = ArrayShapeCollector::in($this->parser->parse($token->text));
        $violations = [];
        $reportedUntil = 0;

        foreach ($shapes as $shape) {
            $start = $this->line($shape, 'startLine');

            $sourceLine = $file->lines[$token->line + $start - 2] ?? '';

            if (
                $start <= $reportedUntil
                || $this->fitsOnOneLine($shape, $sourceLine)
                || $this->isOnePerLine($shape, $lines)
            ) {
                continue;
            }

            $reportedUntil = $this->line($shape, 'endLine');
            $violations[] = new Violation(
                $this->id(),
                $file->path,
                $token->line + $start - 1,
                'write the array shape one key per line with a trailing comma.',
            );
        }

        return $violations;
    }

    private function fitsOnOneLine(
        ArrayShapeNode $shape,
        string $sourceLine,
    ): bool {
        return $this->line($shape, 'startLine') === $this->line($shape, 'endLine')
            && count($shape->items) <= self::MAX_INLINE_KEYS
            && mb_strlen(mb_rtrim($sourceLine)) <= $this->limit;
    }

    /**
     * @param  list<string>  $lines  the lines of the docblock
     */
    private function isOnePerLine(ArrayShapeNode $shape, array $lines): bool
    {
        if ($shape->items === [] || ! $shape->sealed) {
            return true;
        }

        $previousEnd = $this->line($shape, 'startLine');

        foreach ($shape->items as $item) {
            if ($this->line($item, 'startLine') <= $previousEnd) {
                return false;
            }

            $previousEnd = $this->line($item, 'endLine');
        }

        return $this->line($shape, 'endLine') > $previousEnd
            && str_ends_with(mb_rtrim($lines[$previousEnd - 1]), ',');
    }

    private function line(Node $node, string $attribute): int
    {
        $line = $node->getAttribute($attribute);

        if (is_int($line)) {
            return $line;
        }

        return 0;
    }
}
