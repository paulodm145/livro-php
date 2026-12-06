<?php

// Conversão automática (type juggling)
var_dump('10' + 5);
var_dump('3.5' * 2);
var_dump(10 . ' reais');

// Conversão explícita (casting)
var_dump((int) '42');
var_dump((int) 9.99);
var_dump((float) '1.5');
var_dump((string) 100);
var_dump((bool) 0);
var_dump((bool) '0');
var_dump((bool) '');
var_dump((bool) 'false');

// Verificando o tipo antes de usar
var_dump(is_numeric('12.5'));
var_dump(is_numeric('12,5'));
var_dump(is_int(5), is_string('5'));
