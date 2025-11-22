// FILE: /app/core/CSRF.php
<?php

class CSRF {
    private static $tokenKey = '_csrf_token';

    public static function generateToken() {
        if (!isset($_SESSION[self::$tokenKey])) {
            $_SESSION[self::$tokenKey] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::$tokenKey];
    }

    public static function getToken() {
        return $_SESSION[self::$tokenKey] ?? null;
    }

    public static function validateToken($token) {
        if (!isset($_SESSION[self::$tokenKey])) {
            return false;
        }

        return hash_equals($_SESSION[self::$tokenKey], $token);
    }

    public static function field() {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    public static function check() {
        $request = new Request();

        if (in_array($request->getMethod(), ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $token = $request->getBody('csrf_token') ?? $request->getHeader('X-CSRF-TOKEN');

            if (!$token || !self::validateToken($token)) {
                http_response_code(403);
                die('CSRF token validation failed');
            }
        }
    }
}
