<?php

class Dispatcher
{
    public function dispatch($requestUri)
    {
        $path = parse_url($requestUri, PHP_URL_PATH);
        $path = trim($path, '/');

        if ($path === 'health') {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'ok';
            return;
        }

        $segments = $path === '' ? array() : explode('/', $path);
        $controllerName = isset($segments[0]) && $segments[0] !== '' ? $segments[0] : 'home';
        $action = isset($segments[1]) && $segments[1] !== '' ? $segments[1] : 'index';
        $parameters = array_slice($segments, 2);

        if (!preg_match('/^[a-z][a-z0-9_]*$/', $controllerName) || !preg_match('/^[a-z][a-z0-9_]*$/', $action)) {
            $this->render404();
            return;
        }

        $controllerFile = APP . '/controllers/' . $controllerName . '_controller.php';
        $className = $this->classify($controllerName) . 'Controller';

        if (!file_exists($controllerFile)) {
            $this->render404();
            return;
        }

        require_once $controllerFile;
        $controller = new $className();

        if (!is_callable(array($controller, $action)) || strpos($action, '_') === 0) {
            $this->render404();
            return;
        }

        call_user_func_array(array($controller, $action), $parameters);
    }

    private function classify($name)
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
    }

    private function render404()
    {
        http_response_code(404);
        echo '404 Not Found';
    }
}
