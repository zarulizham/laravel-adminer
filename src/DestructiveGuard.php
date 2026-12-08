<?php

namespace Onecentlin\Adminer;

/**
 * Blocks destructive Adminer requests before Adminer runs.
 *
 * Adminer sends every change as a POST to its single route. The action is the
 * name of the button that was pressed (delete, truncate, drop, ...). SQL comes
 * in "query" (SQL command) or as an uploaded file (Import). check() inspects
 * those and returns why a request is blocked, or null when it may run.
 *
 * SQL matching is keyword based and errs on the side of blocking: a comment or
 * string literal that contains DROP or DELETE is blocked too. Comments are not
 * stripped on purpose, because MySQL runs "/*! ... *\/" comments and "#" is an
 * operator in PostgreSQL.
 */
class DestructiveGuard
{
    /** @var bool */
    protected $disableDelete;

    /** @var bool */
    protected $disableDestructive;

    public function __construct(bool $disableDelete, bool $disableDestructive)
    {
        // Deleting rows is destructive too, so disable_destructive implies disable_delete.
        $this->disableDelete = $disableDelete || $disableDestructive;
        $this->disableDestructive = $disableDestructive;
    }

    public static function fromConfig(): self
    {
        return new self(
            (bool) config('adminer.disable_delete', true),
            (bool) config('adminer.disable_destructive', true)
        );
    }

    public function deleteDisabled(): bool
    {
        return $this->disableDelete;
    }

    public function destructiveDisabled(): bool
    {
        return $this->disableDestructive;
    }

    /**
     * @return string|null the reason the request is blocked, or null to allow it
     */
    public function check(array $get, array $post, array $files)
    {
        if (!$this->disableDelete || (!$post && !$files)) {
            return null;
        }

        // Delete selected rows / this row, Truncate tables.
        foreach (array('delete', 'truncate') as $action) {
            if (isset($post[$action])) {
                return 'Deleting data is disabled (adminer.disable_delete).';
            }
        }

        if ($this->disableDestructive) {
            // Drop tables, views, databases, routines, users...; remove a column
            // in Alter table (drop_col); move tables to another database.
            foreach (array('drop', 'drop_col', 'move') as $action) {
                if (isset($post[$action])) {
                    return 'Destructive actions are disabled (adminer.disable_destructive).';
                }
            }

            // Copy tables with "overwrite" drops the target tables first.
            if (isset($post['copy']) && !empty($post['overwrite'])) {
                return 'Copying with overwrite is disabled (adminer.disable_destructive).';
            }
        }

        $isSqlPage = isset($get['sql']) || isset($get['import']);
        if (!$isSqlPage) {
            return null;
        }

        if (isset($post['query']) && ($reason = $this->checkSql((string) $post['query']))) {
            return $reason;
        }

        // A file on the server (adminer.sql) cannot be inspected reliably.
        if (isset($post['webfile'])) {
            return 'Importing from a server file is disabled while adminer.disable_delete or adminer.disable_destructive is on.';
        }

        if (isset($files['sql_file']['tmp_name'])) {
            $tmpNames = (array) $files['sql_file']['tmp_name'];
            $names = (array) ($files['sql_file']['name'] ?? array());

            foreach ($tmpNames as $i => $tmpName) {
                if ($tmpName === '' || !is_file($tmpName)) {
                    continue;
                }

                // Compressed uploads cannot be inspected without unpacking them.
                if (preg_match('~\.(gz|bz2|zip)$~i', (string) ($names[$i] ?? ''))) {
                    return 'Importing compressed files is disabled while adminer.disable_delete or adminer.disable_destructive is on.';
                }

                if ($reason = $this->checkSql((string) file_get_contents($tmpName))) {
                    return $reason;
                }
            }
        }

        return null;
    }

    /**
     * @return string|null
     */
    protected function checkSql(string $sql)
    {
        if (preg_match('~\b(DELETE|TRUNCATE)\b~i', $sql)) {
            return 'DELETE and TRUNCATE statements are disabled (adminer.disable_delete).';
        }

        if ($this->disableDestructive && preg_match('~\bDROP\b~i', $sql)) {
            return 'DROP statements are disabled (adminer.disable_destructive).';
        }

        return null;
    }
}
