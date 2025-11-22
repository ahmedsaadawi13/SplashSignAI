// FILE: /app/core/Request.php
<?php

class Request {
    private $method;
    private $uri;
    private $params;
    private $query;
    private $body;
    private $headers;
    private $files;

    public function __construct() {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->uri = $this->parseUri();
        $this->params = [];
        $this->query = $_GET;
        $this->body = $this->parseBody();
        $this->headers = $this->parseHeaders();
        $this->files = $_FILES;
    }

    private function parseUri() {
        $uri = $_SERVER['REQUEST_URI'];
        $uri = parse_url($uri, PHP_URL_PATH);
        return rtrim($uri, '/') ?: '/';
    }

    private function parseBody() {
        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH') {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

            if (strpos($contentType, 'application/json') !== false) {
                return json_decode(file_get_contents('php://input'), true) ?? [];
            }

            return $_POST;
        }

        return [];
    }

    private function parseHeaders() {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace('_', '-', substr($key, 5));
                $headers[$header] = $value;
            }
        }
        return $headers;
    }

    public function getMethod() {
        return $this->method;
    }

    public function getUri() {
        return $this->uri;
    }

    public function setParams($params) {
        $this->params = $params;
    }

    public function getParams() {
        return $this->params;
    }

    public function getParam($key, $default = null) {
        return $this->params[$key] ?? $default;
    }

    public function getQuery($key = null, $default = null) {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function getBody($key = null, $default = null) {
        if ($key === null) {
            return $this->body;
        }
        return $this->body[$key] ?? $default;
    }

    public function getHeader($key, $default = null) {
        return $this->headers[$key] ?? $default;
    }

    public function getFile($key) {
        return $this->files[$key] ?? null;
    }

    public function all() {
        return array_merge($this->query, $this->body, $this->params);
    }

    public function get($key, $default = null) {
        return $this->all()[$key] ?? $default;
    }

    public function has($key) {
        return isset($this->all()[$key]);
    }

    public function ip() {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function userAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    public function isPost() {
        return $this->method === 'POST';
    }

    public function isGet() {
        return $this->method === 'GET';
    }

    public function isAjax() {
        return isset($this->headers['X-REQUESTED-WITH']) &&
               strtolower($this->headers['X-REQUESTED-WITH']) === 'xmlhttprequest';
    }

    public function isApi() {
        return strpos($this->uri, '/api/') === 0;
    }
}
