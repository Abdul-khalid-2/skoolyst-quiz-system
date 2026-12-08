<?php
declare(strict_types=1);

namespace Skoolyst\Middleware;

use Skoolyst\Core\Response;

class AdminMiddleware {
    public function handle(): void {
        if (!is_authenticated()) {
            $isPage = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
            Response::redirect($isPage ? login_url($_SERVER['REQUEST_URI'] ?? null) : route('login'));
        }

        if (!is_admin()) {
            Response::redirect(route('home'));
        }

        // Any admin form submit may change public data: drop the cached copies once the request has finished.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            register_shutdown_function('cache_flush');
        }
    }
}
