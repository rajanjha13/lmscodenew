<?php
/**
 * Auto-initializes database tables from database/schema.sql on first boot
 * if the `students` table does not exist yet.
 */
function nexedu_auto_init_schema($host, $user, $pass, $dbName)
{
    $lockFile = sys_get_temp_dir() . '/.lms_schema_' . md5($host . '|' . $dbName);
    if (file_exists($lockFile)) {
        return;
    }

    $schemaFile = __DIR__ . '/schema.sql';
    if (!file_exists($schemaFile) || !$host || !$dbName) {
        return;
    }

    try {
        $mysqli = @new mysqli($host, $user, $pass, $dbName);
        if ($mysqli->connect_errno) {
            return;
        }
        $check = @$mysqli->query("SHOW TABLES LIKE 'students'");
        if ($check && $check->num_rows > 0) {
            @file_put_contents($lockFile, '1');
            $mysqli->close();
            return;
        }

        $sql = file_get_contents($schemaFile);
        if ($sql) {
            $mysqli->multi_query($sql);
            while ($mysqli->more_results() && $mysqli->next_result()) {
                // flush multi_query results
            }
            @file_put_contents($lockFile, '1');
        }
        $mysqli->close();
    } catch (Throwable $e) {
        // fail-safe: never crash request if auto-init cannot connect yet
    }
}
