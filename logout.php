<?php
/**
 * @package    RumahSakit
 * Proses Logout
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\Session;

Session::destroy();
header('Location: index.php');
exit;
