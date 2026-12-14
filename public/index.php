<?php

use CodeIgniter\Boot;
use Config\Paths;

/*
 * This server's PHP (Apache) cannot always allocate PCRE JIT memory; the
 * resulting warning becomes an exception and fails random requests (seen in
 * the router and in PDF export). JIT is only a speed-up, so keep it off.
 * Permanent fix: set pcre.jit=0 in the Apache php.ini.
 */
ini_set('pcre.jit', '0');

/*
 *---------------------------------------------------------------
 * CHECK PHP VERSION
 *---------------------------------------------------------------
 */

$minPhpVersion = '8.2'; // If you update this, don't forget to update `spark`.
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
    $message = sprintf(
        'Your PHP version must be %s or higher to run CodeIgniter. Current version: %s',
        $minPhpVersion,
        PHP_VERSION,
    );

    header('HTTP/1.1 503 Service Unavailable.', true, 503);
    echo $message;

    exit(1);
}

/*
 *---------------------------------------------------------------
 * SET THE CURRENT DIRECTORY
 *---------------------------------------------------------------
 */

// Path to the front controller (this file)
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);

// Ensure the current directory is pointing to the front controller's directory
if (getcwd() . DIRECTORY_SEPARATOR !== FCPATH) {
    chdir(FCPATH);
}

/*
 *---------------------------------------------------------------
 * BOOTSTRAP THE APPLICATION
 *---------------------------------------------------------------
 * This process sets up the path constants, loads and registers
 * our autoloader, along with Composer's, loads our constants
 * and fires up an environment-specific bootstrapping.
 */

// LOAD OUR PATHS CONFIG FILE
// This is the line that might need to be changed, depending on your folder structure.
require FCPATH . '../app/Config/Paths.php';
// ^^^ Change this line if you move your application folder

$paths = new Paths();

/*
 *---------------------------------------------------------------
 * NOT INSTALLED YET: SEND THE VISITOR TO THE WEB INSTALLER
 *---------------------------------------------------------------
 * Without a .env file there are no database settings, so the
 * application cannot run. Redirect to public/installer/ when it is
 * switched on; otherwise explain how to switch it on.
 */
if (! is_file(rtrim($paths->envDirectory, '\\/') . DIRECTORY_SEPARATOR . '.env')) {
    if (is_file(FCPATH . 'installer' . DIRECTORY_SEPARATOR . 'index.php')) {
        $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
        header('Cache-Control: no-store');
        header('Location: ' . $base . '/installer/', true, 302);

        exit(0);
    }

    header('HTTP/1.1 503 Service Unavailable.', true, 503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "This site is not installed yet: the settings file (.env) is missing.\n"
        . "Rename the folder public/installer_off to public/installer and open this address again to run the installer.\n";

    exit(1);
}

// LOAD THE FRAMEWORK BOOTSTRAP FILE
require $paths->systemDirectory . '/Boot.php';

exit(Boot::bootWeb($paths));
