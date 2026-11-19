<?php

declare(strict_types=1);

$fails = trans_choice('messages.apples', 2, ['count' => $n]);

$failsToo = trans_choice(
    key: 'messages.apples',
    number: $n,
    replace: ['count' => $n]
);

$inner = array_merge(
    [],
    trans_choice('messages.pears', 1, ['count' => 1]),
);

$noArray = trans_choice('messages.apples', 2);

$passes = trans_choice(
    'messages.apples',
    $n,
    ['count' => $n],
);

$named = trans_choice(
    key: 'messages.apples',
    number: $n,
    replace: ['count' => $n],
);
