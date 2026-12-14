<?php

declare(strict_types=1);

use App\Config\Resources;
use App\Controllers\ResourceController;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Every generic resource must resolve to a real list route, otherwise its
 * create/edit links and post-save redirects point at missing pages.
 *
 * @internal
 */
final class ResourcePathsTest extends CIUnitTestCase
{
    public function testEveryResourcePathHasAListRoute(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();
        $get = array_keys($routes->getRoutes('GET'));

        $missing = [];

        foreach (array_keys(Resources::all()) as $key) {
            $path = ResourceController::PATHS[$key] ?? $key;

            if (! in_array($path, $get, true)) {
                $missing[] = $key . ' -> /' . $path;
            }
        }

        $this->assertSame([], $missing, 'Resources without a matching route: ' . implode(', ', $missing));
    }
}
