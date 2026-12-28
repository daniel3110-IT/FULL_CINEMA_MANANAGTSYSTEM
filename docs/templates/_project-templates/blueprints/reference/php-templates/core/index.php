<?php

/**
 * __PROJECT_NAME__ - front controller (target: app/public/index.php).
 *
 * Pattern from AI_CINEHAUS_Cinemasystem kino/index.php (enum Seite), improved:
 *  - English enum cases, file name == enum value (app/pages/<value>.php)
 *  - JSON routes are declared ON the enum (isJson()) - no second list that can drift
 *    (AI_CINEHAUS_Cinemasystem bug: chat_vorschlaege existed as page logic but not in the enum)
 *  - app/src and app/pages live outside the DocumentRoot
 */

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

enum Route: string
{
    case Home   = 'home';
    case Health = 'health';

    public function title(): string
    {
        return match ($this) {
            self::Home   => 'Home',
            self::Health => 'Health',
        };
    }

    /** Routes that answer with JSON and skip the HTML layout. */
    public function isJson(): bool
    {
        return match ($this) {
            self::Health => true,
            default      => false,
        };
    }
}

session_start_secure();

$route = Route::tryFrom((string)($_GET['page'] ?? 'home'));
$pageFile = $route !== null ? __DIR__ . '/../pages/' . $route->value . '.php' : null;

if ($route !== null && $route->isJson()) {
    try {
        require $pageFile;
    } catch (PDOException) {
        json_out(503, ['status' => 'error', 'error' => 'database unavailable']);
    }
    exit;
}

http_response_code($route !== null ? 200 : 404);
$title = ($route?->title() ?? 'Not found') . ' – ' . env('APP_NAME', '__PROJECT_NAME__');
$active = $route?->value ?? '';

ob_start();
require __DIR__ . '/../views/layout_header.php';
if ($route !== null) {
    try {
        require $pageFile;
    } catch (PDOException) {
        // Details are already in the error log (pdo()); visitors get a generic message.
        http_response_code(503);
        echo '<section class="app-stack"><h1 class="app-title">Service temporarily unavailable</h1>'
            . '<p>Please try again in a moment.</p></section>';
    }
} else {
    echo '<section class="app-stack"><h1 class="app-title">404 – Page not found</h1>'
        . '<p><a class="app-btn" href="' . e(url('home')) . '">Back to home</a></p></section>';
}
require __DIR__ . '/../views/layout_footer.php';
ob_end_flush();
