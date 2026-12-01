<?php

namespace App\Console\Crud;

/**
 * The field types `make:crud` can generate.
 */
enum CrudFieldType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Date = 'date';
}
