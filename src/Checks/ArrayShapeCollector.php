<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

use Override;
use PHPStan\PhpDocParser\Ast\AbstractNodeVisitor;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\NodeTraverser;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;

final class ArrayShapeCollector extends AbstractNodeVisitor
{
    /**
     * @var list<ArrayShapeNode>
     */
    private array $shapes = [];

    /**
     * @return list<ArrayShapeNode>
     */
    public static function in(PhpDocNode $docblock): array
    {
        $collector = new self;

        new NodeTraverser([$collector])->traverse([$docblock]);

        return $collector->shapes;
    }

    #[Override]
    public function enterNode(Node $node): null
    {
        if ($node instanceof ArrayShapeNode) {
            $this->shapes[] = $node;
        }

        return null;
    }
}
