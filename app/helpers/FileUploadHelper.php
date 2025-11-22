// FILE: /app/helpers/FileUploadHelper.php
<?php

class FileUploadHelper {
    private static $allowedMimes = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'doc' => 'application/msword',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg'
    ];

    private static $maxFileSize = 10485760; // 10MB

    public static function upload($file, $destination, $allowedTypes = ['pdf']) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Exception('No file uploaded');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload error: ' . self::getUploadErrorMessage($file['error']));
        }

        if ($file['size'] > self::$maxFileSize) {
            throw new Exception('File size exceeds maximum allowed size of ' . self::formatBytes(self::$maxFileSize));
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $isValidType = false;
        foreach ($allowedTypes as $type) {
            if (isset(self::$allowedMimes[$type]) && self::$allowedMimes[$type] === $mimeType) {
                $isValidType = true;
                break;
            }
        }

        if (!$isValidType) {
            throw new Exception('Invalid file type. Allowed types: ' . implode(', ', $allowedTypes));
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = self::generateUniqueFilename($extension);
        $uploadPath = rtrim($destination, '/') . '/' . $filename;

        $directory = dirname($uploadPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to move uploaded file');
        }

        return [
            'filename' => $filename,
            'path' => $uploadPath,
            'size' => $file['size'],
            'mime_type' => $mimeType,
            'original_name' => basename($file['name'])
        ];
    }

    public static function generateUniqueFilename($extension) {
        return uniqid('file_', true) . '_' . time() . '.' . $extension;
    }

    public static function delete($filePath) {
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        return false;
    }

    public static function getFileSize($filePath) {
        if (file_exists($filePath)) {
            return filesize($filePath);
        }
        return 0;
    }

    public static function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private static function getUploadErrorMessage($errorCode) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive',
            UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
        ];

        return $errors[$errorCode] ?? 'Unknown upload error';
    }

    public static function validatePath($path) {
        $realPath = realpath($path);
        $basePath = realpath(__DIR__ . '/../../storage/uploads');

        if ($realPath === false || strpos($realPath, $basePath) !== 0) {
            throw new Exception('Invalid file path');
        }

        return $realPath;
    }

    public static function serveFile($filePath, $filename = null, $disposition = 'attachment') {
        $validatedPath = self::validatePath($filePath);

        if (!file_exists($validatedPath)) {
            http_response_code(404);
            die('File not found');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $validatedPath);
        finfo_close($finfo);

        $filename = $filename ?: basename($validatedPath);

        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($validatedPath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        readfile($validatedPath);
        exit;
    }
}
