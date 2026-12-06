<?php

declare(strict_types=1);

$i = 1;

while ($i <= 30) {
    echo match (true) {
        $i % 15 === 0 => 'FizzBuzz',
        $i % 3 === 0 => 'Fizz',
        $i % 5 === 0 => 'Buzz',
        default => $i,
    } . "\n";

    $i++;
}
