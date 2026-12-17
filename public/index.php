<?php
// public/index.php - entry point

require __DIR__ . '/../vendor/autoload.php';              // Composer (Dompdf)
require __DIR__ . '/../app/config/config.php';
require __DIR__ . '/../app/config/database.php';
require __DIR__ . '/../app/helpers/functions.php';

// Load classes from app/core, app/models and app/controllers by file name.
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = ROOT_PATH . "/app/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

Auth::start();

// Every POST must carry a valid CSRF token (forms add it with Csrf::field()).
if (is_post()) {
    Csrf::verify();
}

// Routes
$router = new Router();

$router->get('/', function () {
    redirect(Auth::role() === 'admin' ? '/admin/questions' : '/dashboard');
}, false, '');

$router->get('/dashboard', [DashboardController::class, 'index']);

$router->get('/login',     [AuthController::class, 'showLogin'], true);
$router->post('/login',    [AuthController::class, 'login'], true);
$router->get('/register',  [AuthController::class, 'showRegister'], true);
$router->post('/register', [AuthController::class, 'register'], true);
$router->post('/logout',   [AuthController::class, 'logout'], false, '');

// Aktor kedua: admin mengelola pertanyaan_sjh.
$router->get('/admin/questions',              [AdminController::class, 'index'],   false, 'admin');
$router->get('/admin/questions/create',       [AdminController::class, 'create'],  false, 'admin');
$router->post('/admin/questions',             [AdminController::class, 'store'],   false, 'admin');
$router->get('/admin/questions/{id}/edit',    [AdminController::class, 'edit'],    false, 'admin');
$router->post('/admin/questions/{id}',        [AdminController::class, 'update'],  false, 'admin');
$router->post('/admin/questions/{id}/delete', [AdminController::class, 'destroy'], false, 'admin');

$router->get('/materials',                 [MaterialController::class, 'index']);
$router->get('/materials/create',          [MaterialController::class, 'create']);
$router->post('/materials',                [MaterialController::class, 'store']);
$router->get('/materials/{id}',            [MaterialController::class, 'show']);
$router->get('/materials/{id}/edit',       [MaterialController::class, 'edit']);
$router->post('/materials/{id}',           [MaterialController::class, 'update']);
$router->post('/materials/{id}/delete',    [MaterialController::class, 'destroy']);
$router->get('/materials/{id}/foto',       [MaterialController::class, 'foto']);
$router->get('/materials/{id}/sertifikat', [MaterialController::class, 'sertifikat']);
$router->post('/materials/{id}/lots',      [MaterialController::class, 'storeLot']);
$router->post('/lots/{id}/delete',         [MaterialController::class, 'destroyLot']);


$router->get('/suppliers',              [SupplierController::class, 'index']);
$router->post('/suppliers',             [SupplierController::class, 'store']);
$router->post('/suppliers/{id}',        [SupplierController::class, 'update']);
$router->post('/suppliers/{id}/delete', [SupplierController::class, 'destroy']);

$router->get('/checklist',  [ChecklistController::class, 'index']);
$router->post('/checklist', [ChecklistController::class, 'store']);

$router->get('/reports',         [ReportController::class, 'index']);
$router->get('/reports/sjh/pdf', [ReportController::class, 'sjhPdf']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $ex) {
    http_response_code(500);
    error_log((string) $ex);
    echo APP_DEBUG ? '<pre>' . e((string) $ex) . '</pre>' : 'Terjadi kesalahan pada server.';
}
