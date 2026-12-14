<?php

/**
 * Part of the web installer (index.php in this folder). Starts CodeIgniter the way public/index.php does — same steps,
 * same .env — without running a page, so the installer can call App\Libraries\Installer.
 */
if (! defined('FCPATH') || ! class_exists(\CodeIgniter\Boot::class, false)) {
    http_response_code(404);
    exit('Not Found');
}

final class InstallerBoot extends \CodeIgniter\Boot
{
    public static function start(\Config\Paths $paths): void
    {
        static::definePathConstants($paths);
        if (! defined('APP_NAMESPACE')) {
            static::loadConstants();
        }
        static::checkMissingExtensions();
        static::loadDotEnv($paths);
        static::defineEnvironment();
        static::loadEnvironmentBootstrap($paths);
        static::loadCommonFunctions();
        static::loadAutoloader();
        static::autoloadHelpers();
        \Config\Services::createRequest(new \Config\App());
    }
}
