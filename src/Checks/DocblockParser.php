<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;

final readonly class DocblockParser
{
    private Lexer $lexer;

    private PhpDocParser $parser;

    public function __construct()
    {
        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);
        $constants = new ConstExprParser($config);
        $types = new TypeParser($config, $constants);

        $this->lexer = new Lexer($config);
        $this->parser = new PhpDocParser($config, $types, $constants);
    }

    public function parse(string $docblock): PhpDocNode
    {
        $tokens = new TokenIterator($this->lexer->tokenize($docblock));

        return $this->parser->parse($tokens);
    }
}
