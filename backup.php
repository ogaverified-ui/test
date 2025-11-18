<?php
// Simple backup script - run via cron
$backup_file = 'backups/db_backup_' . date("Y-m-d-H-i-s") . '.sql';
$command = "mysqldump --user=username --password=password database_name > $backup_file";
system($command);

// Keep only last 7 backups
$backups = glob('backups/db_backup_*.sql');
if (count($backups) > 7) {
    array_map('unlink', array_slice($backups, 0, count($backups) - 7));
}
?>