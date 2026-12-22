<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * The only way the app calls SQL Server stored procedures.
 *
 * Procedure and parameter names are code constants, never user input; they are
 * still checked against a strict pattern because they are written into the
 * batch. Every value is passed as a bound parameter.
 */
class StoredProcedure
{
    private const NAME = '/^[A-Za-z_][A-Za-z0-9_]{0,127}$/';

    private const SQL_TYPE = '/^(INT|BIGINT|SMALLINT|TINYINT|BIT|DATE|DATETIME|N?VARCHAR\((\d{1,4}|MAX)\)|N?CHAR\(\d{1,4}\))$/';

    /** Runs a read procedure and returns its rows. */
    public static function select(string $proc, array $params = []): array
    {
        [$args, $bindings] = self::arguments($params);

        return DB::select('SET NOCOUNT ON; EXEC dbo.'.self::name($proc).$args.';', $bindings);
    }

    /** Runs a read procedure and returns its first row, or null. */
    public static function first(string $proc, array $params = []): ?object
    {
        return self::select($proc, $params)[0] ?? null;
    }

    /**
     * Runs a write procedure and returns its OUTPUT parameters.
     *
     * @param  array<string, mixed>  $params  input parameters, name => value
     * @param  array<string, string>  $outputs  OUTPUT parameters, name => SQL type (e.g. ['New_x' => 'INT'])
     * @return array<string, mixed>
     */
    public static function execute(string $proc, array $params = [], array $outputs = []): array
    {
        [$args, $bindings] = self::arguments($params);

        $declare = [];
        $assign = [];
        $read = [];
        foreach ($outputs as $name => $type) {
            $name = self::name($name);
            $type = strtoupper(trim($type));
            if (! preg_match(self::SQL_TYPE, $type)) {
                throw new InvalidArgumentException("Unsupported OUTPUT type for @{$name}.");
            }
            $declare[] = "@{$name} {$type}";
            $assign[] = "@{$name} = @{$name} OUTPUT";
            $read[] = "@{$name} AS [{$name}]";
        }

        if ($outputs !== []) {
            $args .= ($args === '' ? ' ' : ', ').implode(', ', $assign);
        }

        $sql = 'SET NOCOUNT ON; '
            .($declare !== [] ? 'DECLARE '.implode(', ', $declare).'; ' : '')
            .'EXEC dbo.'.self::name($proc).$args.'; '
            .($read !== [] ? 'SELECT '.implode(', ', $read).';' : '');

        if ($read === []) {
            DB::statement($sql, $bindings);

            return [];
        }

        $row = DB::select($sql, $bindings)[0] ?? null;

        return $row ? (array) $row : array_fill_keys(array_keys($outputs), null);
    }

    /** SQL Server error number of a failed call (50000+ = THROWn by a procedure), or null. */
    public static function errorNumber(Throwable $e): ?int
    {
        for ($cur = $e; $cur !== null; $cur = $cur->getPrevious()) {
            if ($cur instanceof PDOException && is_array($cur->errorInfo) && isset($cur->errorInfo[1])) {
                return (int) $cur->errorInfo[1];
            }
        }

        return null;
    }

    /**
     * The message written for the user by a procedure's THROW (error 50000+),
     * without the driver prefix. Null for any other error, whose details must
     * not be shown on screen.
     */
    public static function userMessage(Throwable $e): ?string
    {
        $number = self::errorNumber($e);
        if ($number === null || $number < 50000) {
            return null;
        }

        for ($cur = $e; $cur !== null; $cur = $cur->getPrevious()) {
            if ($cur instanceof PDOException && isset($cur->errorInfo[2])) {
                // "[Microsoft][ODBC Driver 17 for SQL Server][SQL Server]message"
                return trim((string) preg_replace('/^(\[[^\]]*\])+/', '', (string) $cur->errorInfo[2]));
            }
        }

        return null;
    }

    /** @return array{0: string, 1: array} " @a = ?, @b = ?" and the bound values */
    private static function arguments(array $params): array
    {
        $parts = [];
        foreach (array_keys($params) as $name) {
            $parts[] = '@'.self::name((string) $name).' = ?';
        }

        return [$parts === [] ? '' : ' '.implode(', ', $parts), array_values($params)];
    }

    private static function name(string $name): string
    {
        if (! preg_match(self::NAME, $name)) {
            throw new InvalidArgumentException('Invalid procedure or parameter name.');
        }

        return $name;
    }
}
