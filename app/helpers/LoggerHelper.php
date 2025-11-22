// FILE: /app/helpers/LoggerHelper.php
<?php

class LoggerHelper {
    private static $logPath = null;

    /**
     * Initialize logger
     */
    private static function init() {
        if (self::$logPath === null) {
            self::$logPath = __DIR__ . '/../../storage/logs';

            if (!is_dir(self::$logPath)) {
                mkdir(self::$logPath, 0755, true);
            }
        }
    }

    /**
     * Log a message
     *
     * @param string $category
     * @param string $message
     * @param string $level
     */
    public static function log($category, $message, $level = 'INFO') {
        self::init();

        $date = date('Y-m-d');
        $timestamp = date('Y-m-d H:i:s');
        $logFile = self::$logPath . "/app-{$date}.log";

        $userId = Auth::id() ?? 'guest';
        $tenantId = Auth::tenantId() ?? 'none';

        $logEntry = sprintf(
            "[%s] [%s] [%s] [User:%s] [Tenant:%s] %s\n",
            $timestamp,
            $level,
            $category,
            $userId,
            $tenantId,
            $message
        );

        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

        if ($level === 'ERROR' || $level === 'CRITICAL') {
            error_log($logEntry);
        }
    }

    /**
     * Log info message
     *
     * @param string $category
     * @param string $message
     */
    public static function info($category, $message) {
        self::log($category, $message, 'INFO');
    }

    /**
     * Log warning message
     *
     * @param string $category
     * @param string $message
     */
    public static function warning($category, $message) {
        self::log($category, $message, 'WARNING');
    }

    /**
     * Log error message
     *
     * @param string $category
     * @param string $message
     */
    public static function error($category, $message) {
        self::log($category, $message, 'ERROR');
    }

    /**
     * Log critical message
     *
     * @param string $category
     * @param string $message
     */
    public static function critical($category, $message) {
        self::log($category, $message, 'CRITICAL');
    }

    /**
     * Log activity for audit trail
     *
     * @param string $action
     * @param string $entity
     * @param int $entityId
     * @param array $details
     */
    public static function activity($action, $entity, $entityId, $details = []) {
        $message = sprintf(
            "Action: %s | Entity: %s | ID: %s | Details: %s",
            $action,
            $entity,
            $entityId,
            json_encode($details)
        );

        self::log('Activity', $message, 'INFO');
    }

    /**
     * Log API request
     *
     * @param string $method
     * @param string $endpoint
     * @param int $statusCode
     * @param float $duration
     */
    public static function api($method, $endpoint, $statusCode, $duration = 0) {
        $message = sprintf(
            "Method: %s | Endpoint: %s | Status: %s | Duration: %.3fs",
            $method,
            $endpoint,
            $statusCode,
            $duration
        );

        self::log('API', $message, 'INFO');
    }

    /**
     * Log security event
     *
     * @param string $event
     * @param string $details
     */
    public static function security($event, $details = '') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $message = sprintf(
            "Event: %s | IP: %s | Details: %s",
            $event,
            $ip,
            $details
        );

        self::log('Security', $message, 'WARNING');
    }

    /**
     * Get recent logs
     *
     * @param int $lines
     * @param string $date
     * @return array
     */
    public static function getRecentLogs($lines = 100, $date = null) {
        self::init();

        $date = $date ?? date('Y-m-d');
        $logFile = self::$logPath . "/app-{$date}.log";

        if (!file_exists($logFile)) {
            return [];
        }

        $file = new SplFileObject($logFile);
        $file->seek(PHP_INT_MAX);
        $totalLines = $file->key() + 1;

        $startLine = max(0, $totalLines - $lines);

        $logs = [];
        $file->seek($startLine);

        while (!$file->eof()) {
            $line = trim($file->current());
            if ($line) {
                $logs[] = $line;
            }
            $file->next();
        }

        return $logs;
    }

    /**
     * Clear old logs
     *
     * @param int $daysToKeep
     */
    public static function clearOldLogs($daysToKeep = 30) {
        self::init();

        $files = glob(self::$logPath . '/app-*.log');
        $cutoffDate = strtotime("-{$daysToKeep} days");

        foreach ($files as $file) {
            if (filemtime($file) < $cutoffDate) {
                unlink($file);
            }
        }
    }
}
