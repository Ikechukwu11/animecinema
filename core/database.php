<?php

declare(strict_types=1);

/**
 * Integrated Database & Minimal ORM Logic
 * Supporting multiple configurable connections (SQLite, MySQL, PostgreSQL)
 *
 * Write schema SQL in MySQL dialect (SQLite / PostgreSQL forms are also
 * understood) and run it through db_exec(). It is translated for the
 * active PDO driver.
 *
 * DDL handling:
 *  - AUTO_INCREMENT / SERIAL / AUTOINCREMENT
 *  - integer, text, blob, json, date/time, uuid, boolean types
 *  - ENUM(...)                      -> TEXT CHECK (col IN (...))
 *  - inline INDEX / KEY / UNIQUE KEY / FULLTEXT inside CREATE TABLE
 *                                    -> separate CREATE INDEX statements
 *  - ON UPDATE CURRENT_TIMESTAMP    -> triggers (SQLite / PostgreSQL)
 *  - MySQL table options (ENGINE, CHARSET, COLLATE, COMMENT, ...)
 *  - string literals are never rewritten
 *
 * Only DDL (CREATE / ALTER / DROP) gets type rewriting. Regular queries
 * (SELECT / INSERT / UPDATE / DELETE) are left alone apart from NOW() and
 * backtick quoting, so column names like "timestamp" or "json" are safe.
 *
 * Assumes one CREATE TABLE per db_exec() call.
 */

/** Regex fragment matching a single-quoted SQL string literal. */
const DB_SQL_STRING = '\x27(?:[^\x27\\\\]|\\\\.|\x27\x27)*\x27';

function db_config(): array
{
    return require __DIR__ . '/../app/config/database.php';
}

/**
 * Automatically adapts standard SQLite schema dialect into target database driver format.
 *
 * Handles a single statement. Inline indexes / triggers that must run as
 * extra statements are produced by db_prepare_statements() (used by db_exec()).
 */
function db_adapt_sql(string $sql, string $connection = 'default'): string
{
    $pdo = db($connection);
    $driver = db_driver_name($pdo);

    $isDdl = (bool) preg_match('/^\s*(?:CREATE|ALTER|DROP)\b/i', $sql);
    $portable = ($driver === 'sqlite' || $driver === 'pgsql');

    /*
     * ENUM needs the quoted values, so convert before masking strings.
     */
    if ($isDdl && $portable) {
        $sql = db_adapt_enums($sql);
    }

    /*
     * String literals are masked so no rule can ever rewrite them.
     */
    $strings = [];
    $sql = db_mask_strings($sql, $strings);

    /*
     * Regular queries: only NOW() and backtick quoting.
     * Column names like "timestamp" or "json" stay untouched.
     */
    if (!$isDdl) {
        if ($driver !== 'mysql') {
            $sql = preg_replace('/\bNOW\(\)/i', 'CURRENT_TIMESTAMP', $sql);
        }
        if ($driver === 'pgsql') {
            $sql = preg_replace('/`/', '"', $sql);
        }
        return db_unmask_strings($sql, $strings);
    }

    switch ($driver) {

        /*
         * ============================================================
         * MYSQL
         * ============================================================
         *
         * MySQL is the reference dialect.
         */
        case 'mysql':

            /*
             * SQLite-style auto increment.
             */
            $sql = preg_replace(
                '/\bINTEGER\s+PRIMARY\s+KEY\s+AUTOINCREMENT\b/i',
                'INT NOT NULL AUTO_INCREMENT PRIMARY KEY',
                $sql
            );

            /*
             * PostgreSQL serial types.
             */
            $sql = preg_replace('/\bBIGSERIAL\b/i', 'BIGINT AUTO_INCREMENT', $sql);
            $sql = preg_replace('/\bSERIAL\b/i', 'INT AUTO_INCREMENT', $sql);

            $sql = preg_replace(
                '/\bGENERATED\s+BY\s+DEFAULT\s+AS\s+IDENTITY\b/i',
                'AUTO_INCREMENT',
                $sql
            );

            /*
             * Types.
             */
            $sql = preg_replace('/\bINTEGER\b/i', 'INT', $sql);
            $sql = preg_replace('/\bBOOLEAN\b/i', 'TINYINT(1)', $sql);
            $sql = preg_replace('/\bUUID\b/i', 'CHAR(36)', $sql);
            $sql = preg_replace('/\bJSONB\b/i', 'JSON', $sql);
            $sql = preg_replace('/\bBYTEA\b/i', 'BLOB', $sql);

            /*
             * PostgreSQL TIMESTAMP WITH TIME ZONE.
             */
            $sql = preg_replace(
                '/\bTIMESTAMP\s*\(\s*\d+\s*\)\s+WITH\s+TIME\s+ZONE\b/i',
                'TIMESTAMP',
                $sql
            );

            $sql = preg_replace(
                '/\bTIMESTAMP\s+WITH\s+TIME\s+ZONE\b/i',
                'TIMESTAMP',
                $sql
            );

            /*
             * TEXT/LONGTEXT primary keys and unique keys cannot be
             * indexed by MySQL without a prefix length.
             */
            $sql = preg_replace(
                '/\b(?:LONGTEXT|MEDIUMTEXT|TEXT)\s+PRIMARY\s+KEY\b/i',
                'VARCHAR(255) PRIMARY KEY',
                $sql
            );

            $sql = preg_replace(
                '/\b(?:LONGTEXT|MEDIUMTEXT|TEXT)(\s+NOT\s+NULL)?\s+UNIQUE\b/i',
                'VARCHAR(255)$1 UNIQUE',
                $sql
            );

            /*
             * CREATE INDEX IF NOT EXISTS is not supported by MySQL.
             */
            $sql = preg_replace(
                '/\bCREATE\s+UNIQUE\s+INDEX\s+IF\s+NOT\s+EXISTS\b/i',
                'CREATE UNIQUE INDEX',
                $sql
            );

            $sql = preg_replace(
                '/\bCREATE\s+INDEX\s+IF\s+NOT\s+EXISTS\b/i',
                'CREATE INDEX',
                $sql
            );

            /*
             * Booleans.
             */
            $sql = preg_replace('/\bTRUE\b/i', '1', $sql);
            $sql = preg_replace('/\bFALSE\b/i', '0', $sql);

            break;


        /*
         * ============================================================
         * POSTGRESQL
         * ============================================================
         */
        case 'pgsql':

            /*
             * --------------------------------------------------------
             * AUTO INCREMENT
             * --------------------------------------------------------
             */

            $sql = preg_replace(
                '/\bBIGINT(?:\s+UNSIGNED)?(?:\s+NOT\s+NULL)?\s+AUTO_INCREMENT(?:\s+PRIMARY\s+KEY)?(?:\s+NOT\s+NULL)?/i',
                'BIGSERIAL PRIMARY KEY',
                $sql
            );

            $sql = preg_replace(
                '/\b(?:MEDIUM|SMALL|TINY)?INT(?:EGER)?(?!\w)(?:\s*\(\s*\d+\s*\))?(?:\s+UNSIGNED)?(?:\s+NOT\s+NULL)?\s+AUTO_INCREMENT(?:\s+PRIMARY\s+KEY)?(?:\s+NOT\s+NULL)?/i',
                'SERIAL PRIMARY KEY',
                $sql
            );

            /*
             * SQLite form.
             */
            $sql = preg_replace(
                '/\bINTEGER\s+PRIMARY\s+KEY\s+AUTOINCREMENT\b/i',
                'SERIAL PRIMARY KEY',
                $sql
            );


            /*
             * --------------------------------------------------------
             * UNSIGNED
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\s+UNSIGNED\b/i', '', $sql);


            /*
             * --------------------------------------------------------
             * INTEGER TYPES
             * --------------------------------------------------------
             *
             * Flags (TINYINT(1) / BOOLEAN) stay SMALLINT so that
             * 0/1 values work the same on every driver.
             */

            $sql = preg_replace('/\bTINYINT(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'SMALLINT', $sql);
            $sql = preg_replace('/\bBOOLEAN\b/i', 'SMALLINT', $sql);
            $sql = preg_replace('/\bMEDIUMINT(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'INTEGER', $sql);
            $sql = preg_replace('/\bSMALLINT(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'SMALLINT', $sql);
            $sql = preg_replace('/\bBIGINT(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'BIGINT', $sql);
            $sql = preg_replace('/\bINT(?:EGER)?(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'INTEGER', $sql);


            /*
             * --------------------------------------------------------
             * FLOATS
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\bDOUBLE\b(?!\s+PRECISION)/i', 'DOUBLE PRECISION', $sql);


            /*
             * --------------------------------------------------------
             * TEXT / BINARY
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\b(?:TINY|MEDIUM|LONG)TEXT\b/i', 'TEXT', $sql);
            $sql = preg_replace('/\b(?:TINY|MEDIUM|LONG)?BLOB\b/i', 'BYTEA', $sql);


            /*
             * --------------------------------------------------------
             * UUID / ULID
             * --------------------------------------------------------
             *
             * MySQL CHAR(36) -> PostgreSQL UUID.
             * ULID (CHAR(26)) has no native type: VARCHAR(26).
             */
            $sql = preg_replace('/\bCHAR\s*\(\s*36\s*\)/i', 'UUID', $sql);
            $sql = preg_replace('/\bCHAR\s*\(\s*26\s*\)/i', 'VARCHAR(26)', $sql);


            /*
             * --------------------------------------------------------
             * DATE/TIME + JSON
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\bDATETIME(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'TIMESTAMP', $sql);
            $sql = preg_replace('/\bJSON\b/i', 'JSONB', $sql);


            /*
             * MySQL NOW() -> PostgreSQL CURRENT_TIMESTAMP.
             */
            $sql = preg_replace('/\bNOW\(\)/i', 'CURRENT_TIMESTAMP', $sql);


            /*
             * --------------------------------------------------------
             * MySQL table options, ON UPDATE (handled by triggers in
             * db_exec()), CREATE INDEX IF NOT EXISTS
             * --------------------------------------------------------
             */
            $sql = db_strip_mysql_options($sql);
            $sql = db_create_index_if_not_exists($sql);


            /*
             * Flags are SMALLINT, so TRUE/FALSE become 1/0.
             */
            $sql = preg_replace('/\bTRUE\b/i', '1', $sql);
            $sql = preg_replace('/\bFALSE\b/i', '0', $sql);


            /*
             * Backtick identifiers -> standard quoting.
             * Last, strings are masked.
             */
            $sql = preg_replace('/`/', '"', $sql);

            break;


        /*
         * ============================================================
         * SQLITE
         * ============================================================
         */
        case 'sqlite':

            /*
             * --------------------------------------------------------
             * AUTO INCREMENT
             * --------------------------------------------------------
             *
             * Any MySQL INT flavour, or PostgreSQL SERIAL.
             */

            $sql = preg_replace(
                '/\b(?:BIG|MEDIUM|SMALL|TINY)?INT(?:EGER)?(?!\w)(?:\s*\(\s*\d+\s*\))?(?:\s+UNSIGNED)?(?:\s+NOT\s+NULL)?\s+AUTO_INCREMENT(?:\s+PRIMARY\s+KEY)?(?:\s+NOT\s+NULL)?/i',
                'INTEGER PRIMARY KEY AUTOINCREMENT',
                $sql
            );

            $sql = preg_replace(
                '/\b(?:BIG)?SERIAL(?:\s+PRIMARY\s+KEY)?(?!\w)/i',
                'INTEGER PRIMARY KEY AUTOINCREMENT',
                $sql
            );


            /*
             * --------------------------------------------------------
             * UNSIGNED
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\s+UNSIGNED\b/i', '', $sql);


            /*
             * --------------------------------------------------------
             * INTEGER TYPES
             * --------------------------------------------------------
             *
             * All integer flavours -> INTEGER (also fixes INT(11) widths).
             */
            $sql = preg_replace(
                '/\b(?:BIG|MEDIUM|SMALL|TINY)?INT(?:EGER)?(?!\w)(?:\s*\(\s*\d+\s*\))?/i',
                'INTEGER',
                $sql
            );

            $sql = preg_replace('/\bBOOLEAN\b/i', 'INTEGER', $sql);


            /*
             * --------------------------------------------------------
             * TEXT / BINARY
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\b(?:TINY|MEDIUM|LONG)TEXT\b/i', 'TEXT', $sql);
            $sql = preg_replace('/\b(?:TINY|MEDIUM|LONG)?BLOB\b/i', 'BLOB', $sql);
            $sql = preg_replace('/\bBYTEA\b/i', 'BLOB', $sql);


            /*
             * --------------------------------------------------------
             * UUID / ULID
             * --------------------------------------------------------
             *
             * CHAR(36)/CHAR(26) are already valid SQLite.
             */
            $sql = preg_replace('/\bUUID\b/i', 'CHAR(36)', $sql);


            /*
             * --------------------------------------------------------
             * JSON
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\bJSONB?\b/i', 'TEXT', $sql);


            /*
             * --------------------------------------------------------
             * DATE/TIME
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\s+WITH(?:OUT)?\s+TIME\s+ZONE\b/i', '', $sql);
            $sql = preg_replace('/\b(?:DATETIME|TIMESTAMP)(?!\w)(?:\s*\(\s*\d+\s*\))?/i', 'TEXT', $sql);
            $sql = preg_replace('/\bNOW\(\)/i', 'CURRENT_TIMESTAMP', $sql);


            /*
             * --------------------------------------------------------
             * MySQL table options, ON UPDATE (handled by triggers in
             * db_exec()), CREATE INDEX IF NOT EXISTS
             * --------------------------------------------------------
             */
            $sql = db_strip_mysql_options($sql);
            $sql = db_create_index_if_not_exists($sql);


            /*
             * --------------------------------------------------------
             * BOOLEAN VALUES
             * --------------------------------------------------------
             */
            $sql = preg_replace('/\bTRUE\b/i', '1', $sql);
            $sql = preg_replace('/\bFALSE\b/i', '0', $sql);

            break;
    }

    if ($portable) {
        $sql = db_drop_redundant_primary_key($sql);
    }

    return db_unmask_strings($sql, $strings);
}


/* ======================================================================
 * ADAPTER HELPERS
 * ====================================================================== */

function db_driver_name(PDO $pdo): string
{
    return strtolower($pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
}

/**
 * Quote an identifier for the active driver (`col` on MySQL, "col" elsewhere).
 */
function db_quote_ident(string $name, string $connection = 'default'): string
{
    $q = db_driver_name(db($connection)) === 'mysql' ? '`' : '"';
    return implode('.', array_map(
        fn($part) => $q . str_replace($q, $q . $q, $part) . $q,
        explode('.', $name)
    ));
}

function db_mask_strings(string $sql, array &$store): string
{
    return preg_replace_callback('/' . DB_SQL_STRING . '/s', function ($m) use (&$store) {
        $key = "\x01" . count($store) . "\x02";
        $store[$key] = $m[0];
        return $key;
    }, $sql);
}

function db_unmask_strings(string $sql, array $store): string
{
    return $store ? strtr($sql, $store) : $sql;
}

/**
 * ENUM('a','b') -> TEXT CHECK (col IN ('a','b'))
 */
function db_adapt_enums(string $sql): string
{
    $s = DB_SQL_STRING;
    $pattern = '/([`"]?\w+[`"]?)\s+ENUM\s*\(\s*(' . $s . '(?:\s*,\s*' . $s . ')*)\s*\)/i';

    return preg_replace($pattern, '$1 TEXT CHECK ($1 IN ($2))', $sql);
}

/**
 * If a column became an auto-increment primary key inline, a table-level
 * single-column PRIMARY KEY (id) would be a duplicate. Drop it.
 */
function db_drop_redundant_primary_key(string $sql): string
{
    if (preg_match('/\b(?:BIGSERIAL|SERIAL|AUTOINCREMENT)\b/i', $sql)) {
        $sql = preg_replace(
            '/,\s*PRIMARY\s+KEY\s*\(\s*[`"]?\w+[`"]?\s*\)/i',
            '',
            $sql
        );
    }
    return $sql;
}

/**
 * MySQL-only table/column options (SQLite / PostgreSQL).
 * Runs on masked SQL (string literals are placeholders).
 */
function db_strip_mysql_options(string $sql): string
{
    $patterns = [
        '/\s+ENGINE\s*=\s*\w+/i',
        '/\s+AUTO_INCREMENT\s*=\s*\d+/i',
        '/\s+ROW_FORMAT\s*=\s*\w+/i',
        '/\s+(?:DEFAULT\s+)?(?:CHARACTER\s+SET|CHARSET)\s*=?\s*(?:utf8\w*|latin1|ascii|binary)\b/i',
        '/\s+COLLATE\s*=?\s*(?:utf8|latin1|ascii)\w*/i',
        '/\s+COMMENT\s*=?\s*\x01\d+\x02/',
        '/\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP(?:\s*\(\s*\d*\s*\))?/i',
    ];

    foreach ($patterns as $pattern) {
        $sql = preg_replace($pattern, '', $sql);
    }
    return $sql;
}

function db_create_index_if_not_exists(string $sql): string
{
    $sql = preg_replace(
        '/\bCREATE\s+UNIQUE\s+INDEX\b(?!\s+IF\s+NOT\s+EXISTS)/i',
        'CREATE UNIQUE INDEX IF NOT EXISTS',
        $sql
    );

    return preg_replace(
        '/\bCREATE\s+INDEX\b(?!\s+IF\s+NOT\s+EXISTS)/i',
        'CREATE INDEX IF NOT EXISTS',
        $sql
    );
}


/* ======================================================================
 * INLINE INDEXES + ON UPDATE TRIGGERS (SQLite / PostgreSQL)
 * ====================================================================== */

/**
 * Returns [mainStatement, ...extraStatements].
 */
function db_prepare_statements(string $sql, string $driver, string $connection = 'default'): array
{
    $extra = [];

    if ($driver === 'sqlite' || $driver === 'pgsql') {
        [$sql, $extra] = db_extract_table_extras($sql, $driver);
    }

    return array_merge([db_adapt_sql($sql, $connection)], $extra);
}

/**
 * Pulls inline INDEX/KEY/UNIQUE KEY/FULLTEXT definitions and
 * ON UPDATE CURRENT_TIMESTAMP columns out of a CREATE TABLE.
 *
 * @return array [cleanedSql, extraStatements[]]
 */
function db_extract_table_extras(string $sql, string $driver): array
{
    if (!preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"]?(\w+)[`"]?/i', $sql, $m)) {
        return [$sql, []];
    }

    $table = $m[1];
    $extra = [];

    /*
     * 1. ON UPDATE CURRENT_TIMESTAMP columns -> triggers
     */
    $triggerSql = [];
    if (
        preg_match_all(
            '/[`"]?(\w+)[`"]?\s+(?:DATETIME|TIMESTAMP)(?:\s*\(\s*\d+\s*\))?[^,]*?\bON\s+UPDATE\s+CURRENT_TIMESTAMP\b/i',
            $sql,
            $cm
        )
    ) {
        foreach (array_unique($cm[1]) as $col) {
            $triggerSql = array_merge($triggerSql, db_updated_at_trigger($table, $col, $driver));
        }
    }

    /*
     * 2. Inline indexes -> CREATE INDEX statements
     */
    $cols = '((?:[^()]|\([^)]*\))*)'; // allows prefix lengths like col(191)
    $pattern = '/,\s*(?:(UNIQUE|FULLTEXT|SPATIAL)\s+)?(?:INDEX|KEY)\b\s*(?:[`"]?(\w+)[`"]?)?\s*\(' . $cols . '\)(?:\s+USING\s+\w+)?/i';

    $sql = preg_replace_callback($pattern, function ($mm) use ($table, $driver, &$extra) {
        $kind = strtoupper($mm[1] ?? '');
        $name = $mm[2] ?? '';
        $columns = preg_replace('/\(\s*\d+\s*\)/', '', $mm[3]); // drop prefix lengths
        $columns = trim(str_replace('`', '', $columns));

        if ($name === '') {
            $name = 'idx_' . trim(preg_replace('/\W+/', '_', $columns), '_');
        }

        // SQLite/PostgreSQL index names are global, MySQL's are per-table.
        if (stripos($name, $table) === false) {
            $name = $table . '_' . $name;
        }

        if ($kind === 'FULLTEXT' || $kind === 'SPATIAL') {
            if ($driver === 'pgsql' && $kind === 'FULLTEXT') {
                $parts = array_map(
                    fn($c) => "coalesce(" . trim($c) . ", '')",
                    explode(',', $columns)
                );
                $extra[] = "CREATE INDEX IF NOT EXISTS {$name} ON {$table} "
                    . "USING GIN (to_tsvector('simple', " . implode(" || ' ' || ", $parts) . "))";
            }
            // SQLite has no FULLTEXT without an FTS5 virtual table: skipped.
            return '';
        }

        $unique = ($kind === 'UNIQUE') ? 'UNIQUE ' : '';
        $extra[] = "CREATE {$unique}INDEX IF NOT EXISTS {$name} ON {$table} ({$columns})";
        return '';
    }, $sql);

    return [$sql, array_merge($extra, $triggerSql)];
}

/**
 * Emulates MySQL's  col DATETIME ... ON UPDATE CURRENT_TIMESTAMP
 */
function db_updated_at_trigger(string $table, string $col, string $driver): array
{
    $trg = "trg_{$table}_{$col}_on_update";

    if ($driver === 'sqlite') {
        return [
            "CREATE TRIGGER IF NOT EXISTS {$trg} AFTER UPDATE ON {$table} "
            . "FOR EACH ROW WHEN NEW.{$col} IS OLD.{$col} "
            . "BEGIN UPDATE {$table} SET {$col} = CURRENT_TIMESTAMP WHERE rowid = NEW.rowid; END",
        ];
    }

    if ($driver === 'pgsql') {
        $fn = "fn_{$table}_{$col}_on_update";
        return [
            "CREATE OR REPLACE FUNCTION {$fn}() RETURNS TRIGGER AS \$\$ "
            . "BEGIN NEW.{$col} = CURRENT_TIMESTAMP; RETURN NEW; END; \$\$ LANGUAGE plpgsql",
            "DROP TRIGGER IF EXISTS {$trg} ON {$table}",
            "CREATE TRIGGER {$trg} BEFORE UPDATE ON {$table} "
            . "FOR EACH ROW EXECUTE PROCEDURE {$fn}()",
        ];
    }

    return [];
}


function db(string $connection = 'default'): PDO
{
    static $connections = [];
    if (isset($connections[$connection]))
        return $connections[$connection];

    $configList = db_config();
    if (!isset($configList[$connection])) {
        throw new Exception("Database connection profile '$connection' not found.");
    }

    $config = $configList[$connection];
    $driver = $config['driver'] ?? 'sqlite';

    try {
        if ($driver === 'sqlite') {
            $path = $config['database'];
            if ($path !== ':memory:') {
                $dir = dirname($path);
                if (!file_exists($dir))
                    mkdir($dir, 0777, true);
            }
            $pdo = new PDO('sqlite:' . $path);
            // 🔥 CRITICAL SETTINGS (DO NOT SKIP)
            $pdo->exec("PRAGMA journal_mode=WAL;");
            $pdo->exec("PRAGMA synchronous=NORMAL;");
            $pdo->exec("PRAGMA busy_timeout = 5000;");
        } elseif ($driver === 'mysql' || $driver === 'pgsql') {
            $host = $config['host'] ?? '127.0.0.1';
            $port = $config['port'] ?? ($driver === 'mysql' ? '3306' : '5432');
            $dbName = $config['database'];
            $user = $config['username'] ?? 'root';
            $pass = $config['password'] ?? '';

            $dsn = "$driver:host=$host;port=$port;dbname=$dbName";
            if ($driver === 'mysql')
                $dsn .= ";charset=utf8mb4";

            $pdo = new PDO($dsn, $user, $pass);
        } else {
            throw new Exception("Unsupported database driver: $driver");
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $connections[$connection] = $pdo;
        return $pdo;
    } catch (PDOException $e) {
        // Log the real cause; never expose DSN/credentials to the client.
        error_log("[db:$connection] connection failed: " . $e->getMessage());
        throw new RuntimeException('Database connection failed.', 0, $e);
    }
}

/**
 * Procedural wrapper to execute a statement and apply dialect adaptations.
 * Inline indexes / triggers are executed as extra statements where needed.
 */
function db_exec(string $sql, string $connection = 'default'): int|false
{
    $pdo = db($connection);
    $driver = db_driver_name($pdo);
    $statements = db_prepare_statements($sql, $driver, $connection);

    $result = false;
    foreach ($statements as $i => $statement) {
        $r = $pdo->exec($statement);
        if ($i === 0) {
            $result = $r;
        }
    }

    return $result;
}


function db_querry(string $sql, array $params = [], string $connection = 'default'): PDOStatement
{
    $stmt = db($connection)->prepare(db_adapt_sql($sql, $connection));
    $stmt->execute($params);
    return $stmt;
}


function db_query(
    string $sql,
    array $params = [],
    string $connection = 'default'
): PDOStatement {
    $pdo = db($connection);
    $adaptedSql = db_adapt_sql($sql, $connection);

    try {
        $stmt = $pdo->prepare($adaptedSql);
        $stmt->execute($params);

        return $stmt;
    } catch (PDOException $e) {
        error_log(sprintf(
            '[DB ERROR] connection=%s SQLSTATE=%s message=%s param_count=%d sql_length=%d',
            $connection,
            $e->getCode(),
            $e->getMessage(),
            count($params),
            strlen($adaptedSql)
        ));

        throw $e;
    }
}


function model_all(string $table, string $orderBy = 'id DESC', string $connection = 'default'): array
{
    return db_query("SELECT * FROM $table ORDER BY $orderBy", [], $connection)->fetchAll();
}

function model_find(string $table, mixed $value, string $column = 'id', string $connection = 'default'): ?array
{
    $row = db_query("SELECT * FROM {$table} WHERE {$column} = ? LIMIT 1", [$value], $connection)->fetch();
    return $row ?: null;
}

function model_create(string $table, array $data, string $connection = 'default'): int
{
    $columns = implode(',', array_keys($data));
    $placeholders = implode(',', array_fill(0, count($data), '?'));
    db_query("INSERT INTO $table ($columns) VALUES ($placeholders)", array_values($data), $connection);

    $pdo = db($connection);

    // PostgreSQL needs the sequence name (SERIAL creates {table}_id_seq).
    if (db_driver_name($pdo) === 'pgsql') {
        try {
            return (int) $pdo->lastInsertId("{$table}_id_seq");
        } catch (PDOException $e) {
            return 0;
        }
    }

    return (int) $pdo->lastInsertId();
}

function model_update(string $table, int $id, array $data, string $connection = 'default'): int
{
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
    $params = array_values($data);
    $params[] = $id;
    db_query("UPDATE $table SET $set WHERE id = ?", $params, $connection);
    return $id;
}

function model_delete(string $table, int $id, string $connection = 'default'): bool
{
    return db_query("DELETE FROM $table WHERE id = ?", [$id], $connection)->rowCount() > 0;
}

function model_delete_where(string $table, array $where, string $connection = 'default'): bool
{
    $conditions = implode(' AND ', array_map(fn($k) => "$k = ?", array_keys($where)));
    $params = array_values($where);
    return db_query("DELETE FROM $table WHERE $conditions", $params, $connection)->rowCount() > 0;
}

/**
 * Universal paginator with optional search and exact-match filters.
 *
 * LIMIT and OFFSET are interpolated directly as PHP ints — avoids PDO
 * treating them as quoted strings (the '50' OFFSET '0' MySQL error).
 * Identifiers are quoted per driver (backticks on MySQL, double quotes on
 * SQLite / PostgreSQL) and search uses ILIKE on PostgreSQL so it stays
 * case-insensitive like MySQL / SQLite.
 *
 * Returns:
 * [
 *   'data'        => array,  // rows for current page
 *   'meta'        => [
 *     'page'        => int,
 *     'perPage'     => int,
 *     'total'       => int,
 *     'pages'       => int,
 *     'search'      => string,
 *   ]
 * ]
 *
 * Example:
 *   model_paginate('users',
 *       page: 2, perPage: 25,
 *       search: 'john', searchColumns: ['username','email'],
 *       filters: ['role' => 'admin']);
 */
function model_paginate(
    string $table,
    int $page = 1,
    int $perPage = 50,
    string $search = '',
    array $searchColumns = [],
    array $filters = [],
    string $orderBy = 'id DESC',
    string $connection = 'default'
): array {
    $page = max(1, $page);
    $perPage = max(1, $perPage);
    $offset = ($page - 1) * $perPage;

    $db = db($connection);
    $q = fn(string $name): string => db_quote_ident($name, $connection);
    $likeOp = db_driver_name($db) === 'pgsql' ? 'ILIKE' : 'LIKE';

    $conditions = [];
    $params = [];

    // Exact-match filters (e.g. ['status' => 'active', 'role' => 'admin'])
    // Array values become IN (...) lists.
    foreach ($filters as $col => $val) {
        if (is_array($val)) {
            if (empty($val)) {
                $conditions[] = '1 = 0';
                continue;
            }

            $placeholders = implode(',', array_fill(0, count($val), '?'));
            $conditions[] = $q((string) $col) . " IN ({$placeholders})";

            foreach ($val as $item) {
                $params[] = $item;
            }
        } else {
            $conditions[] = $q((string) $col) . ' = ?';
            $params[] = $val;
        }
    }

    // LIKE search across specified columns
    if ($search !== '' && !empty($searchColumns)) {
        $likes = array_map(fn($col) => $q((string) $col) . " {$likeOp} ?", $searchColumns);
        $conditions[] = '(' . implode(' OR ', $likes) . ')';
        foreach ($searchColumns as $_) {
            $params[] = "%{$search}%";
        }
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $tableQ = $q($table);

    // Count
    $count = $db->prepare("SELECT COUNT(*) FROM {$tableQ} {$where}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    // Data — LIMIT and OFFSET are safe PHP ints, interpolated directly
    $stmt = $db->prepare(
        "SELECT * FROM {$tableQ} {$where} ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}"
    );
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    return [
        'data' => $data,
        'meta' => [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'search' => $search,
        ],
    ];
}
