<?php

namespace App\Support\Database;

use Illuminate\Database\PostgresConnection as BasePostgresConnection;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * A PostgreSQL connection that writes dates with their UTC offset, so a timestampTz column
 * and every query binding hold the same instant whatever timezone the Carbon value is in.
 * Columns without a timezone ignore the offset and keep their wall-clock value.
 */
class PostgresConnection extends BasePostgresConnection
{
    protected function getDefaultQueryGrammar(): PostgresGrammar
    {
        return new class($this) extends PostgresGrammar
        {
            public function getDateFormat(): string
            {
                return 'Y-m-d H:i:sP';
            }
        };
    }
}
