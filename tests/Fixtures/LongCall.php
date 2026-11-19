<?php

declare(strict_types=1);

$short = sprintf('Order %d is %s.', $id, $status);

$long = sprintf('Order %d is %s, not pending, so it cannot be marked as shipped.', $id, $status);

$multiline = sprintf(
    'Order %d is %s, not pending, so it cannot be marked as shipped.',
    $id,
    $status,
);

throw_unless(
    $id > 0,
    RuntimeException::class,
    sprintf('Order %d is %s, not pending, so it cannot be shipped.', $id, $status),
);
