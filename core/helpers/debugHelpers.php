<?php
declare(strict_types=1);

/**
 * Debug helpers: show which table and field each value is saved in.
 *
 * Loaded automatically by core/config/bootstrap.php (every file in core/helpers).
 * It is used by:
 *   1. db():                         $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [DebugStatement::class]);
 *   2. the footer:             echo debugRender();   (src/layout/footer.php)
 *
 * Safety: nothing is recorded unless APP_DEBUG is on. The panel is shown to EVERY logged-in user (for testing),
 * so APP_DEBUG must be false on the real server.
 * Values of passwords, tokens and sessions are hidden.
 */

if (!function_exists('debugOn')) {
    function debugOn(): bool
    {
        return (bool) config('app.debug');
    }
}

if (!function_exists('debugRecord')) {
    /**
     * Keep one SQL statement. Saves (INSERT / UPDATE / DELETE) are also kept in the session,
     * because most forms redirect after saving.
     *
     * @param array<int|string,mixed> $params
     */
    function debugRecord(string $sql, array $params): void
    {
        if (!debugOn()) {
            return;
        }
        $sql = trim((string) preg_replace('/\s+/', ' ', $sql));

        // The session table is written on every request: not useful here
        if (preg_match('/\b(FROM|INTO|UPDATE)\s+`?sessions`?\b/i', $sql)) {
            return;
        }
        if (preg_match('/password|token|secret/i', $sql)) {
            $params = array_map(static fn (): string => '*** disembunyikan ***', $params);
        }

        $entry = ['sql' => $sql, 'params' => $params];
        $GLOBALS['debug_queries'][] = $entry;

        if (preg_match('/^(INSERT|UPDATE|DELETE|REPLACE)\b/i', $sql) && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['debug_writes'][] = $entry;
            $_SESSION['debug_writes']   = array_slice($_SESSION['debug_writes'], -60);
        }
    }
}

if (!class_exists('DebugStatement')) {
    /** A PDOStatement that records what it runs. */
    class DebugStatement extends PDOStatement
    {
        /** @var array<int|string,mixed> values given with bindValue() */
        private array $bound = [];

        protected function __construct()
        {
        }

        public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
        {
            $this->bound[is_int($param) ? $param - 1 : ltrim($param, ':')] = $value;

            return parent::bindValue($param, $value, $type);
        }

        public function execute(?array $params = null): bool
        {
            $done = parent::execute($params);
            debugRecord($this->queryString, $params ?? $this->bound);

            return $done;
        }
    }
}

if (!function_exists('debugFields')) {
    /**
     * Table and field => value of one statement.
     *
     * @param  array<int|string,mixed> $params
     * @return array{0:string,1:string,2:array<string,mixed>} [action, table, fields]
     */
    function debugFields(string $sql, array $params): array
    {
        $action = strtoupper((string) strtok($sql, ' '));
        $table  = preg_match('/\b(?:INTO|UPDATE|FROM)\s+`?([a-z0-9_]+)`?/i', $sql, $m) ? $m[1] : '?';

        $position = 0;
        $value    = static function (string $token) use ($params, &$position): mixed {
            $token = trim($token);
            if ($token === '?') {
                return $params[$position++] ?? null;
            }
            if (str_starts_with($token, ':')) {
                $name = substr($token, 1);
                return $params[$name] ?? $params[$token] ?? null;
            }
            return $token; // fixed text in the SQL
        };

        $fields = [];
        if (preg_match('/^(?:INSERT|REPLACE)\b[^(]*\(([^)]*)\)\s*VALUES\s*\((.*?)\)(?:\s+ON DUPLICATE|$)/i', $sql, $m)) {
            $columns = array_map(static fn (string $c): string => trim($c, " `"), explode(',', $m[1]));
            foreach (explode(',', $m[2]) as $i => $token) {
                if (isset($columns[$i])) {
                    $fields[$columns[$i]] = $value($token);
                }
            }
        } elseif ($action === 'UPDATE' || $action === 'DELETE') {
            preg_match_all('/`?([a-z0-9_]+)`?\s*(?:=|<=|>=)\s*(:[a-z0-9_]+|\?)/i', $sql, $found, PREG_SET_ORDER);
            foreach ($found as $pair) {
                $fields[$pair[1]] = $value($pair[2]);
            }
        }

        return [$action, $table, $fields];
    }
}

if (!function_exists('debugRender')) {
    /** The panel at the bottom of a page. Empty unless APP_DEBUG is on and someone is logged in (all roles, for testing). */
    function debugRender(): string
    {
        if (!debugOn() || currentUser() === null) {
            return '';
        }

        $writes = $_SESSION['debug_writes'] ?? [];
        $reads  = array_filter(
            $GLOBALS['debug_queries'] ?? [],
            static fn (array $q): bool => stripos($q['sql'], 'SELECT') === 0
        );
        unset($_SESSION['debug_writes']); // shown once

        $block = static function (array $queries): string {
            $html = '';
            foreach ($queries as $q) {
                [$action, $table, $fields] = debugFields($q['sql'], $q['params']);
                $html .= '<div style="margin:0 0 .75rem"><strong>' . e($action . ' ' . $table) . '</strong>';
                foreach ($fields as $field => $v) {
                    $html .= '<div style="padding-left:1rem">' . e($field) . ' = ' . e($v === null ? 'NULL' : (string) $v) . '</div>';
                }
                $html .= '<div style="padding-left:1rem;opacity:.6">' . e($q['sql']) . '</div></div>';
            }
            return $html !== '' ? $html : '<div style="opacity:.6">Tiada.</div>';
        };

        return '<details style="margin:1rem;padding:.75rem 1rem;border:1px dashed #b45309;border-radius:8px;background:#fffbeb;color:#1f2937;'
            . 'font:12px/1.5 Consolas,monospace;overflow-wrap:anywhere">'
            . '<summary style="cursor:pointer;font-weight:700">Debug: data disimpan (' . count($writes) . ') / dibaca (' . count($reads) . ')</summary>'
            . '<p style="font-weight:700;margin:.75rem 0 .5rem">DISIMPAN (termasuk sebelum redirect)</p>' . $block($writes)
            . '<p style="font-weight:700;margin:.75rem 0 .5rem">DIBACA oleh halaman ini</p>' . $block($reads)
            . '</details>';
    }
}
