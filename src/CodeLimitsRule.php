<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits;

use Boquizo\PHPStanCodeLimits\Checks\ArraySpreadCheck;
use Boquizo\PHPStanCodeLimits\Checks\BritishSpellings;
use Boquizo\PHPStanCodeLimits\Checks\Check;
use Boquizo\PHPStanCodeLimits\Checks\ClosureUseOrderCheck;
use Boquizo\PHPStanCodeLimits\Checks\ConcatenationCheck;
use Boquizo\PHPStanCodeLimits\Checks\DocblockProseCheck;
use Boquizo\PHPStanCodeLimits\Checks\DocblockRedundantCheck;
use Boquizo\PHPStanCodeLimits\Checks\DocblockShapeCheck;
use Boquizo\PHPStanCodeLimits\Checks\EllipsisCheck;
use Boquizo\PHPStanCodeLimits\Checks\ForeachCheck;
use Boquizo\PHPStanCodeLimits\Checks\LongCallCheck;
use Boquizo\PHPStanCodeLimits\Checks\MatchArmCheck;
use Boquizo\PHPStanCodeLimits\Checks\MethodCountCheck;
use Boquizo\PHPStanCodeLimits\Checks\NestedArgumentsCheck;
use Boquizo\PHPStanCodeLimits\Checks\ParameterCountCheck;
use Boquizo\PHPStanCodeLimits\Checks\PromotedConstructorCheck;
use Boquizo\PHPStanCodeLimits\Checks\ReturnCountCheck;
use Boquizo\PHPStanCodeLimits\Checks\SignatureCheck;
use Boquizo\PHPStanCodeLimits\Checks\SourceFile;
use Boquizo\PHPStanCodeLimits\Checks\SpellingCheck;
use Boquizo\PHPStanCodeLimits\Checks\StaticClosureCheck;
use Boquizo\PHPStanCodeLimits\Checks\ThrowCheck;
use Boquizo\PHPStanCodeLimits\Checks\TransChoiceCheck;
use Boquizo\PHPStanCodeLimits\Checks\TupleDestructuringCheck;
use InvalidArgumentException;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FileNode> */
final readonly class CodeLimitsRule implements Rule
{
    /**
     * @var list<Check>
     */
    private array $checks;

    /**
     * @param array{
     *     maxParameters: int,
     *     maxReturns: int,
     *     maxMethods: int,
     *     maxLineLength: int,
     *     spellingAdd: array<string, string>,
     *     spellingSkip: list<string>,
     *     longCallFunctions: list<string>,
     *     spellingForeignWords: list<string>,
     *     spellingSkipPaths: list<string>,
     * } $limits
     */
    public function __construct(array $limits)
    {
        $this->checks = [
            new ParameterCountCheck($limits['maxParameters']),
            new ReturnCountCheck($limits['maxReturns']),
            new MethodCountCheck($limits['maxMethods']),
            new SignatureCheck($limits['maxLineLength']),
            new PromotedConstructorCheck,
            new ConcatenationCheck,
            new EllipsisCheck,
            new StaticClosureCheck,
            new ClosureUseOrderCheck,
            new ThrowCheck($limits['maxLineLength']),
            new MatchArmCheck,
            new ForeachCheck($limits['maxLineLength']),
            new NestedArgumentsCheck($limits['maxLineLength']),
            new TupleDestructuringCheck,
            new TransChoiceCheck,
            new ArraySpreadCheck,
            new LongCallCheck(
                $limits['longCallFunctions'],
                $limits['maxLineLength'],
            ),
            new DocblockShapeCheck($limits['maxLineLength']),
            new DocblockRedundantCheck,
            new DocblockProseCheck,
            new SpellingCheck(
                BritishSpellings::words(
                    $limits['spellingAdd'],
                    $limits['spellingSkip'],
                ),
                $limits['spellingForeignWords'],
                $limits['spellingSkipPaths'],
            ),
        ];
    }

    #[Override]
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $path = $scope->getFile();
        $code = (string) file_get_contents($path);

        // The checks need the source text and the byte offsets of the nodes.
        try {
            $file = SourceFile::parse($path, $code);
        } catch (InvalidArgumentException) {
            // ponytail: PHPStan already reports the parse error itself.
            return [];
        }

        $errors = [];

        foreach ($this->checks as $check) {
            foreach ($check->check($file) as $violation) {
                $errors[] = RuleErrorBuilder::message($violation->message)
                    ->identifier("codeLimits.{$violation->rule}")
                    ->line(max(1, $violation->line))
                    ->build();
            }
        }

        return $errors;
    }
}
