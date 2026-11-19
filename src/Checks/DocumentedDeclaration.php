<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use PhpParser\Node;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Property;
use PHPStan\PhpDocParser\Ast\Node as DocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;

final readonly class DocumentedDeclaration
{
    public function __construct(
        public SourceFile $file,
        public Node $node,
        public PhpDocNode $docblock,
        public int $docblockLine,
    ) {}

    public function violation(
        string $rule,
        DocNode $tag,
        string $message,
    ): Violation {
        $line = $tag->getAttribute('startLine');

        if (! is_int($line)) {
            $line = 1;
        }

        return new Violation(
            $rule,
            $this->file->path,
            $this->docblockLine + $line - 1,
            $message,
        );
    }

    public function returnType(): ?Node
    {
        if ($this->node instanceof FunctionLike) {
            return $this->node->getReturnType();
        }

        return null;
    }

    public function declaredType(): ?Node
    {
        if ($this->node instanceof Property || $this->node instanceof ClassConst) {
            return $this->node->type;
        }

        return null;
    }

    public function typeText(?Node $type): string
    {
        if (! $type instanceof Node) {
            return '';
        }

        return $this->file->slice(
            $type->getStartFilePos(),
            $type->getEndFilePos() + 1,
        );
    }
}
