<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;

final class TransChoiceCheck implements Check
{
    private const int REPLACE_POSITION = 2;

    #[Override]
    public function id(): string
    {
        return 'transChoice';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $violations = [];

        $calls = new NodeFinder()->findInstanceOf($file->ast, FuncCall::class);

        foreach ($calls as $call) {
            if (! $this->needsLayout($file, $call)) {
                continue;
            }

            $violations[] = new Violation(
                $this->id(),
                $file->path,
                $call->getStartLine(),
                'trans_choice(): write one argument per line with a trailing comma when passing a replacement array.',
            );
        }

        return $violations;
    }

    private function needsLayout(SourceFile $file, FuncCall $call): bool
    {
        $isTransChoice = $call->name instanceof Name
            && mb_strtolower($call->name->getLast()) === 'trans_choice';

        if (! $isTransChoice || $call->isFirstClassCallable()) {
            return false;
        }

        $args = array_values($call->getArgs());

        return $args !== []
            && self::hasReplacementArray($args)
            && ! $this->isOnePerLine($file, $call, $args);
    }

    /**
     * @param  non-empty-list<Arg>  $args
     */
    public static function hasReplacementArray(array $args): bool
    {
        foreach ($args as $position => $arg) {
            if ($arg->unpack) {
                return false;
            }

            if ($arg->value instanceof Array_ && self::isReplacement($arg, $position)) {
                return true;
            }
        }

        return false;
    }

    private static function isReplacement(Arg $arg, int $position): bool
    {
        if (! $arg->name instanceof Identifier) {
            return $position === self::REPLACE_POSITION;
        }

        return $arg->name->toString() === 'replace';
    }

    /**
     * @param  non-empty-list<Arg>  $args
     */
    private function isOnePerLine(
        SourceFile $file,
        FuncCall $call,
        array $args,
    ): bool {
        $previousEnd = $call->getStartLine();

        foreach ($args as $arg) {
            if ($arg->getStartLine() <= $previousEnd) {
                return false;
            }

            $previousEnd = $arg->getEndLine();
        }

        $tail = $file->slice(
            $args[count($args) - 1]->getEndFilePos() + 1,
            $call->getEndFilePos() + 1,
        );

        return preg_match('/^\s*,[ \t\r]*\n\s*\)$/', $tail) === 1;
    }
}
