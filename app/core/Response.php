// FILE: /app/core/Response.php
<?php

class Response {
    private $statusCode = 200;
    private $headers = [];
    private $body = '';

    public function setStatusCode($code) {
        $this->statusCode = $code;
        return $this;
    }

    public function setHeader($key, $value) {
        $this->headers[$key] = $value;
        return $this;
    }

    public function setBody($body) {
        $this->body = $body;
        return $this;
    }

    public function json($data, $statusCode = 200) {
        $this->setStatusCode($statusCode);
        $this->setHeader('Content-Type', 'application/json');
        $this->setBody(json_encode($data));
        return $this->send();
    }

    public function redirect($url, $statusCode = 302) {
        $this->setStatusCode($statusCode);
        $this->setHeader('Location', $url);
        return $this->send();
    }

    public function send() {
        http_response_code($this->statusCode);

        foreach ($this->headers as $key => $value) {
            header("$key: $value");
        }

        echo $this->body;
        exit;
    }

    public static function error($message, $statusCode = 400) {
        $response = new self();
        return $response->json([
            'status' => 'error',
            'message' => $message
        ], $statusCode);
    }

    public static function success($data = [], $message = 'Success') {
        $response = new self();
        return $response->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], 200);
    }
}
