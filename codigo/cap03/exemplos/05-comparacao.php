<?php

// == compara valores depois de converter os tipos
var_dump(1 == '1');
var_dump('1' == '01');
var_dump(100 == '1e2');
var_dump(null == false);

// === compara valor e tipo
var_dump(1 === '1');
var_dump(1 === 1);

// Desde o PHP 8, string não numérica comparada com número não vira 0
var_dump('abc' == 0);

// Operador nave espacial
var_dump(1 <=> 2);
var_dump(2 <=> 2);
var_dump(3 <=> 2);
