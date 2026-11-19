<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\NodeFinder;

final class ArraySpreadCheck implements Check
{
    #[Override]
    public function id(): string
    {
        return 'arraySpread';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $violations = [];

        $arrays = new NodeFinder()->findInstanceOf($file->ast, Array_::class);

        foreach ($arrays as $array) {
            if (! $this->needsLayout($file, $array)) {
                continue;
            }

            $violations[] = new Violation(
                $this->id(),
                $file->path,
                $array->getStartLine(),
                'an array with a spread is written one item per line with a trailing comma.',
            );
        }

        return $violations;
    }

    private function needsLayout(SourceFile $file, Array_ $array): bool
    {
        $items = $array->items;

        return count($items) >= 2
            && array_any($items, static fn (ArrayItem $item): bool => $item->unpack)
            && ! $this->isOnePerLine($file, $array);
    }

    private function isOnePerLine(SourceFile $file, Array_ $array): bool
    {
        $previousEnd = $array->getStartLine();

        foreach ($array->items as $item) {
            if ($item->getStartLine() <= $previousEnd) {
                return false;
            }

            $previousEnd = $item->getEndLine();
        }

        $tail = $file->slice(
            $this->lastEnd($array) + 1,
            $array->getEndFilePos() + 1,
        );

        return preg_match('/^\s*,[ \t\r]*\n\s*[\])]$/', $tail) === 1;
    }

    private function lastEnd(Array_ $array): int
    {
        $end = $array->getStartFilePos();

        foreach ($array->items as $item) {
            $end = $item->getEndFilePos();
        }

        return $end;
    }
}
