<?php
/**
 * @package    RumahSakit
 * Autoloader PSR-4 untuk semua namespace
 */

spl_autoload_register(function (string $className): void {
    // Map namespace ke folder
    $namespaceMap = [
        'RumahSakit\\Config\\'   => __DIR__ . '/config/',
        'RumahSakit\\Models\\'   => __DIR__ . '/models/',
        'RumahSakit\\Helpers\\'  => __DIR__ . '/helpers/',
        'RumahSakit\\Controllers\\' => __DIR__ . '/controllers/',
    ];

    foreach ($namespaceMap as $namespace => $path) {
        if (strpos($className, $namespace) === 0) {
            $relative = substr($className, strlen($namespace));
            $file = $path . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }

    // Fallback: cari di semua folder
    $dirs = ['config', 'models', 'helpers', 'controllers'];
    $shortName = substr($className, strrpos($className, '\\') + 1);
    foreach ($dirs as $dir) {
        $file = __DIR__ . "/$dir/$shortName.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load semua file model dan helper sekaligus
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/BaseModel.php';
require_once __DIR__ . '/models/Models.php';
require_once __DIR__ . '/helpers/Helpers.php';

use RumahSakit\Helpers\Session;
Session::start();
