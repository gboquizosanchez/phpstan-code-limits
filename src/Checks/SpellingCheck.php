<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use PhpToken;

final readonly class SpellingCheck implements Check
{
    private const array TEXT_TOKENS = [
        T_COMMENT,
        T_DOC_COMMENT,
        T_CONSTANT_ENCAPSED_STRING,
        T_ENCAPSED_AND_WHITESPACE,
    ];

    private const array NAME_TOKENS = [
        T_STRING,
        T_VARIABLE,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
    ];

    private const string NAME_SPLIT = '/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])|[^A-Za-z]+/';

    /**
     * @var array<string, string>
     */
    private array $words;

    private string $pattern;

    private string $foreignPattern;

    /**
     * @param  array<string, string>  $words  British => American
     * @param  list<string>  $foreignWords  words that mark a text as not English
     * @param  list<string>  $skipPaths  regular expressions of the files to skip
     */
    public function __construct(
        array $words,
        array $foreignWords = [],
        private array $skipPaths = [],
    ) {
        $this->words = array_change_key_case($words, CASE_LOWER);

        $quoted = array_map(
            static fn (string $word): string => preg_quote($word, '/'),
            array_keys($this->words),
        );
        $this->pattern = sprintf('/\b(?:%s)\b/iu', implode('|', $quoted));

        $foreign = array_map(
            static fn (string $word): string => preg_quote($word, '/'),
            $foreignWords,
        );
        $this->foreignPattern = sprintf(
            '/\b(?:%s)\b/iu',
            implode('|', [
                ...$foreign,
                '(*FAIL)',
            ]),
        );
    }

    #[Override]
    public function id(): string
    {
        return 'spelling';
    }

    #[Override]
    public function check(SourceFile $file): array
    {
        if ($this->words === [] || $this->isSkipped($file->path)) {
            return [];
        }

        $imports = $this->imports($file);
        $violations = [];

        foreach (PhpToken::tokenize($file->code) as $token) {
            array_push($violations, ...$this->inToken($file, $token, $imports));
        }

        return $violations;
    }

    /**
     * @param  array<int, int>  $imports  start => end byte offsets of the imports
     * @return list<Violation>
     */
    private function inToken(
        SourceFile $file,
        PhpToken $token,
        array $imports,
    ): array {
        if (in_array($token->id, self::TEXT_TOKENS, true)) {
            return $this->inText($file, $token);
        }

        $isName = in_array($token->id, self::NAME_TOKENS, true)
            && ! $this->isImported($token, $imports);

        if ($isName) {
            return $this->inName($file, $token);
        }

        return [];
    }

    /**
     * @return array<int, int>
     */
    private function imports(SourceFile $file): array
    {
        $nodes = new NodeFinder()->find(
            $file->ast,
            static fn (Node $node): bool => $node instanceof Use_
                || $node instanceof GroupUse
                || $node instanceof TraitUse,
        );
        $imports = [];

        foreach ($nodes as $node) {
            $imports[$node->getStartFilePos()] = $node->getEndFilePos();
        }

        return $imports;
    }

    /**
     * @param  array<int, int>  $imports
     */
    private function isImported(PhpToken $token, array $imports): bool
    {
        return array_any(
            $imports,
            static fn (int $end, int $start): bool => $token->pos >= $start
                && $token->pos <= $end,
        );
    }

    /**
     * @return list<Violation>
     */
    private function inName(SourceFile $file, PhpToken $token): array
    {
        $parts = preg_split(self::NAME_SPLIT, $token->text, -1, PREG_SPLIT_NO_EMPTY);

        if ($parts === false) {
            return [];
        }

        $violations = [];

        foreach ($parts as $part) {
            if (isset($this->words[mb_strtolower($part)])) {
                $violations[] = $this->violation($file, $token->line, $part);
            }
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function inText(SourceFile $file, PhpToken $token): array
    {
        if ($this->isForeign($token->text)) {
            return [];
        }

        preg_match_all(
            $this->pattern,
            $token->text,
            $matches,
            PREG_OFFSET_CAPTURE,
        );

        $occurrences = $matches[0];
        $violations = [];

        foreach ($occurrences as [$found, $offset]) {
            $line = $token->line + substr_count($token->text, "\n", 0, $offset);
            $violations[] = $this->violation($file, $line, $found);
        }

        return $violations;
    }

    private function violation(
        SourceFile $file,
        int $line,
        string $found,
    ): Violation {
        return new Violation(
            $this->id(),
            $file->path,
            $line,
            sprintf(
                'use the American spelling "%s" instead of "%s".',
                $this->american($found),
                $found,
            ),
        );
    }

    private function isSkipped(string $path): bool
    {
        return array_any(
            $this->skipPaths,
            static fn (string $pattern): bool => preg_match($pattern, $path) === 1,
        );
    }

    private function isForeign(string $text): bool
    {
        // No `i` flag on the diacritics: it would fold `ı` and `ſ` into `i` and `s`.
        return preg_match('/[\x{00C0}-\x{024F}]/u', $text) === 1
            || preg_match($this->foreignPattern, $text) === 1;
    }

    private function american(string $found): string
    {
        $american = $this->words[mb_strtolower($found)];

        if ($found === mb_strtoupper($found)) {
            return mb_strtoupper($american);
        }

        if ($found === mb_ucfirst($found)) {
            return mb_ucfirst($american);
        }

        return $american;
    }
}
