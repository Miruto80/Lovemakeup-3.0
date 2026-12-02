<?php
    use Dotenv\Dotenv;
    require_once __DIR__ . '/../vendor/autoload.php';
    $dotenv = Dotenv::createImmutable(dirname(__DIR__), 'passconfig.env');
    $dotenv->load();

     define('DB_NAME_1', $_ENV['DB_NAME_1']);
    define('DB_NAME_2', $_ENV['DB_NAME_2']);
    define('DB_HOST', $_ENV['DB_HOST']);
    define('DB_USER', $_ENV['DB_USER']);
    define('DB_USER_2', $_ENV['DB_USER_2']);
    define('DB_PASS', $_ENV['DB_PASS']);

    define('CLOUDINARY_CLOUD_NAME', $_ENV['CLOUDINARY_CLOUD_NAME']);
    define('CLOUDINARY_API_KEY', $_ENV['CLOUDINARY_API_KEY']);
    define('CLOUDINARY_API_SECRET', $_ENV['CLOUDINARY_API_SECRET']);

    date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Caracas');

    define('BACKUP_SCHEDULE', [
        0 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_SUNDAY'] ?? 'FULL')),
        1 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_MONDAY'] ?? 'INCREMENTAL')),
        2 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_TUESDAY'] ?? 'INCREMENTAL')),
        3 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_WEDNESDAY'] ?? 'INCREMENTAL')),
        4 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_THURSDAY'] ?? 'INCREMENTAL')),
        5 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_FRIDAY'] ?? 'INCREMENTAL')),
        6 => strtoupper(trim($_ENV['BACKUP_SCHEDULE_SATURDAY'] ?? 'INCREMENTAL')),
    ]);
?>