<?php
// app/core/Router.php
//
// Every route requires a signed-in business unless it is marked public.
// $role limits a protected route to one actor: 'usaha' (default) or 'admin'.

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, bool $public = false, string $role = 'usaha'): void
    {
        $this->add('GET', $path, $handler, $public, $role);
    }

    public function post(string $path, callable|array $handler, bool $public = false, string $role = 'usaha'): void
    {
        $this->add('POST', $path, $handler, $public, $role);
    }

    private function add(string $method, string $path, callable|array $handler, bool $public, string $role): void
    {
        // "/materials/{id}" -> regex with a named group
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'public', 'role');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = request_path($uri);
        $pathExists = false;
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathExists = true;
            $allowed[] = $route['method'];
            if ($route['method'] !== $method) {
                continue;
            }

            if (!$route['public']) {
                if (!Auth::check()) {
                    flash('warning', 'Silakan masuk terlebih dahulu.');
                    redirect('/login');
                }

                if ($route['role'] !== '' && Auth::role() !== $route['role']) {
                    http_response_code(403);
                    view('stub', ['title' => 'Akses ditolak', 'active' => '',
                                  'message' => 'Anda tidak memiliki izin untuk membuka halaman ini.']);
                    return;
                }
            }

            if ($method === 'POST') {
                Csrf::verify();
            }

            $params = array_values(array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            $this->call($route['handler'], $params);
            return;
        }

        if ($pathExists) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            http_response_code(405);
            view('stub', ['title' => 'Metode tidak diizinkan', 'active' => '',
                          'message' => 'Permintaan ini tidak dapat diproses.']);
            return;
        }

        http_response_code(404);
        view('stub', ['title' => 'Halaman tidak ditemukan', 'active' => '',
                      'message' => 'Alamat yang Anda buka tidak ada.']);
    }

    private function call(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $handler = [new $class(), $method];
        }
        $handler(...$params);
    }
}
