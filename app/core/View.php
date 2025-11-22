// FILE: /app/core/View.php
<?php

class View {
    private $layout = 'layouts/main';
    private $viewPath;

    public function render($view, $data = []) {
        $this->viewPath = __DIR__ . '/../views/';

        extract($data);

        $content = $this->getViewContent($view, $data);

        if ($this->layout) {
            $layoutPath = $this->viewPath . $this->layout . '.php';
            if (file_exists($layoutPath)) {
                include $layoutPath;
            } else {
                echo $content;
            }
        } else {
            echo $content;
        }
    }

    private function getViewContent($view, $data = []) {
        extract($data);

        ob_start();
        $viewFile = $this->viewPath . $view . '.php';

        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            echo "View not found: $view";
        }

        return ob_get_clean();
    }

    public function setLayout($layout) {
        $this->layout = $layout;
    }

    public function noLayout() {
        $this->layout = null;
    }

    public static function partial($partial, $data = []) {
        extract($data);
        $partialPath = __DIR__ . '/../views/partials/' . $partial . '.php';

        if (file_exists($partialPath)) {
            include $partialPath;
        }
    }

    public static function escape($value) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    public static function formatDate($date, $format = 'Y-m-d H:i:s') {
        if (!$date) return '';

        $timezone = Auth::tenant()['default_timezone'] ?? 'UTC';
        $dt = new DateTime($date, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone($timezone));

        return $dt->format($format);
    }

    public static function csrfField() {
        return CSRF::field();
    }

    public static function asset($path) {
        return '/assets/' . ltrim($path, '/');
    }

    public static function url($path = '') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        return $protocol . '://' . $host . '/' . ltrim($path, '/');
    }
}
