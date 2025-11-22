// FILE: /app/core/Router.php
<?php

class Router {
    private $routes = [];
    private $request;

    public function __construct() {
        $this->request = new Request();
    }

    public function get($path, $handler) {
        $this->addRoute('GET', $path, $handler);
    }

    public function post($path, $handler) {
        $this->addRoute('POST', $path, $handler);
    }

    public function put($path, $handler) {
        $this->addRoute('PUT', $path, $handler);
    }

    public function delete($path, $handler) {
        $this->addRoute('DELETE', $path, $handler);
    }

    private function addRoute($method, $path, $handler) {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function dispatch() {
        $method = $this->request->getMethod();
        $uri = $this->request->getUri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = $this->convertToRegex($route['path']);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $params = $this->extractParams($route['path'], $matches);
                $this->request->setParams($params);

                return $this->callHandler($route['handler']);
            }
        }

        http_response_code(404);
        echo "404 - Page Not Found";
    }

    private function convertToRegex($path) {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function extractParams($path, $matches) {
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $path, $paramNames);
        $params = [];

        foreach ($paramNames[1] as $index => $name) {
            $params[$name] = $matches[$index] ?? null;
        }

        return $params;
    }

    private function callHandler($handler) {
        if (is_callable($handler)) {
            return call_user_func($handler, $this->request);
        }

        if (is_string($handler)) {
            list($controllerName, $method) = explode('@', $handler);

            $controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

            if (!file_exists($controllerFile)) {
                throw new Exception("Controller not found: $controllerName");
            }

            require_once $controllerFile;

            if (!class_exists($controllerName)) {
                throw new Exception("Controller class not found: $controllerName");
            }

            $controller = new $controllerName();

            if (!method_exists($controller, $method)) {
                throw new Exception("Method not found: $method in $controllerName");
            }

            return $controller->$method();
        }

        throw new Exception("Invalid route handler");
    }

    public function loadRoutes() {
        $routesFile = __DIR__ . '/../../config/routes.php';

        if (file_exists($routesFile)) {
            require $routesFile;
        }
    }
}
