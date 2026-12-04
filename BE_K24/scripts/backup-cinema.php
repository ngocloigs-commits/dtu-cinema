<?php

// CLI-only full MySQL backup. Credentials stay in the child process environment.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$database = config('database.connections.'.config('database.default'));
if (! in_array($database['driver'], ['mysql', 'mariadb'], true)) {
    fwrite(STDERR, "Script này chỉ dành cho MySQL/MariaDB.\n");
    exit(1);
}
$directory = storage_path('app/backups');
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$path = $directory.'/cinema-'.date('Ymd-His').'.sql';
$handle = fopen($path, 'x');
if (! $handle) {
    exit(1);
}
chmod($path, 0600);
$binary = getenv('MYSQLDUMP_BINARY') ?: (PHP_OS_FAMILY === 'Windows' ? 'C:\\xampp\\mysql\\bin\\mysqldump.exe' : 'mysqldump');
$arguments = [
    $binary, '--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces',
    '--host='.$database['host'], '--port='.($database['port'] ?: '3306'),
    '--user='.$database['username'], $database['database'],
];
$process = proc_open($arguments, [0 => ['pipe', 'r'], 1 => $handle, 2 => ['pipe', 'w']], $pipes, null,
    array_merge(getenv(), ['MYSQL_PWD' => (string) $database['password']]));
if (! is_resource($process)) {
    fclose($handle);
    fwrite(STDERR, "Không khởi động được mysqldump.\n");
    exit(1);
}
fclose($pipes[0]);
$error = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$status = proc_close($process);
fclose($handle);
if ($status !== 0 || filesize($path) === 0) {
    fwrite(STDERR, 'Sao lưu thất bại; không cập nhật dữ liệu. '.$error);
    exit(1);
}
echo 'Backup: '.$path.PHP_EOL;
