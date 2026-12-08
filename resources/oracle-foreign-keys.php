<?php

/**
 * Built-in plugin: correct foreign keys for the Oracle driver.
 *
 * Adminer 5.0.4's Oracle foreign_keys() matches the table name in every
 * schema, so schemas with the same table names (clones) mix up their keys,
 * and it returns the target owner as "db". For Oracle, Adminer's "db" is a
 * tablespace and "ns" is the schema, so a foreign key link jumped to a
 * tablespace named after the owner and lost the schema.
 *
 * This version only reads keys owned by the current schema, pairs columns by
 * position, returns the target schema as "ns" and the target table's
 * tablespace as "db" (empty when it is the current one). Other drivers fall
 * through to Adminer's own foreignKeys() because this returns null.
 */
class AdminerOracleForeignKeys
{
    public function foreignKeys($table)
    {
        if (Adminer\DRIVER !== 'oracle') {
            return null;
        }

        $query = "SELECT c_list.CONSTRAINT_NAME NAME, c_src.COLUMN_NAME SRC_COLUMN,
c_dest.OWNER DEST_OWNER, c_dest.TABLE_NAME DEST_TABLE, c_dest.COLUMN_NAME DEST_COLUMN,
c_list.DELETE_RULE ON_DELETE, t_dest.TABLESPACE_NAME DEST_TABLESPACE
FROM ALL_CONSTRAINTS c_list
JOIN ALL_CONS_COLUMNS c_src ON c_src.OWNER = c_list.OWNER
    AND c_src.CONSTRAINT_NAME = c_list.CONSTRAINT_NAME AND c_src.TABLE_NAME = c_list.TABLE_NAME
JOIN ALL_CONS_COLUMNS c_dest ON c_dest.OWNER = c_list.R_OWNER
    AND c_dest.CONSTRAINT_NAME = c_list.R_CONSTRAINT_NAME AND c_dest.POSITION = c_src.POSITION
LEFT JOIN ALL_TABLES t_dest ON t_dest.OWNER = c_dest.OWNER AND t_dest.TABLE_NAME = c_dest.TABLE_NAME
WHERE c_list.CONSTRAINT_TYPE = 'R'
AND c_list.OWNER = sys_context('USERENV', 'CURRENT_SCHEMA')
AND c_list.TABLE_NAME = " . Adminer\q($table) . "
ORDER BY c_list.CONSTRAINT_NAME, c_src.POSITION";

        $foreignKeys = array();
        foreach (Adminer\get_rows($query) as $row) {
            $name = $row['NAME'];
            if (!isset($foreignKeys[$name])) {
                $tablespace = (string) $row['DEST_TABLESPACE'];
                $foreignKeys[$name] = array(
                    'db' => ($tablespace !== '' && $tablespace !== Adminer\DB ? $tablespace : ''),
                    'ns' => $row['DEST_OWNER'],
                    'table' => $row['DEST_TABLE'],
                    'source' => array(),
                    'target' => array(),
                    'on_delete' => $row['ON_DELETE'],
                    'on_update' => null,
                );
            }
            $foreignKeys[$name]['source'][] = $row['SRC_COLUMN'];
            $foreignKeys[$name]['target'][] = $row['DEST_COLUMN'];
        }

        return $foreignKeys;
    }
}
