<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;

final readonly class LongCallCheck implements Check
{
    private const array THROW_FUNCTIONS = [
        'throw_if',
        'throw_unless',
    ];

    /**
     * @var list<string>
     */
    private array $functions;

    /**
     * @param  list<string>  $functions
     */
    public function __construct(
        array $functions,
        private int $limit = 80,
    ) {
        $this->functions = array_map(mb_strtolower(...), $functions);
    }

    #[Override]
    public function id(): string
    {
        return 'longCall';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        $violations = [];
        $reportedLine = 0;

        $calls = new NodeFinder()->findInstanceOf($file->ast, FuncCall::class);

        foreach ($calls as $call) {
            $line = $call->getStartLine();

            if ($line === $reportedLine || ! $this->isTooLong($file, $call)) {
                continue;
            }

            $reportedLine = $line;
            $violations[] = new Violation(
                $this->id(),
                $file->path,
                $line,
                sprintf(
                    '%s(): the line is longer than %d characters, write one argument per line with a trailing comma.',
                    $this->nameOf($call),
                    $this->limit,
                ),
            );
        }

        return $violations;
    }

    private function isTooLong(SourceFile $file, FuncCall $call): bool
    {
        if (! $this->isCandidate($call)) {
            return false;
        }

        $source = $file->lines[$call->getStartLine() - 1] ?? '';

        // A one line throw_if() or throw_unless() is reported by the throw check.
        return mb_strlen(mb_rtrim($source)) > $this->limit
            && ! $this->isInsideOneLineThrow($file, $call);
    }

    private function isCandidate(FuncCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        $args = array_values($call->getArgs());

        // Another check already reports a trans_choice() with an array.
        return $call->getStartLine() === $call->getEndLine()
            && count($args) >= 2
            && $this->isListed($call)
            && ! $this->isTransChoiceWithArray($call, $args);
    }

    private function isListed(FuncCall $call): bool
    {
        return in_array($this->nameOf($call), $this->functions, true);
    }

    /**
     * @param  non-empty-list<Arg>  $args
     */
    private function isTransChoiceWithArray(FuncCall $call, array $args): bool
    {
        return $this->nameOf($call) === 'trans_choice'
            && TransChoiceCheck::hasReplacementArray($args);
    }

    private function isInsideOneLineThrow(
        SourceFile $file,
        FuncCall $call,
    ): bool {
        $throws = new NodeFinder()->find(
            $file->ast,
            fn (Node $node): bool => $node instanceof FuncCall
                && in_array($this->nameOf($node), self::THROW_FUNCTIONS, true)
                && $node->getStartLine() === $node->getEndLine()
                && $node->getStartLine() === $call->getStartLine(),
        );

        return $throws !== [];
    }

    private function nameOf(FuncCall $call): string
    {
        if (! $call->name instanceof Name) {
            return '';
        }

        return mb_strtolower($call->name->getLast());
    }
}
