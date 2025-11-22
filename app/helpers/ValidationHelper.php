// FILE: /app/helpers/ValidationHelper.php
<?php

class ValidationHelper {
    private static $errors = [];

    public static function validate($data, $rules) {
        self::$errors = [];

        foreach ($rules as $field => $ruleSet) {
            $rulesArray = explode('|', $ruleSet);
            $value = $data[$field] ?? null;

            foreach ($rulesArray as $rule) {
                self::applyRule($field, $value, $rule, $data);
            }
        }

        return empty(self::$errors);
    }

    private static function applyRule($field, $value, $rule, $allData) {
        $params = [];
        if (strpos($rule, ':') !== false) {
            list($rule, $paramString) = explode(':', $rule, 2);
            $params = explode(',', $paramString);
        }

        switch ($rule) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    self::addError($field, "$field is required");
                }
                break;

            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    self::addError($field, "$field must be a valid email address");
                }
                break;

            case 'min':
                if ($value && strlen($value) < $params[0]) {
                    self::addError($field, "$field must be at least {$params[0]} characters");
                }
                break;

            case 'max':
                if ($value && strlen($value) > $params[0]) {
                    self::addError($field, "$field must not exceed {$params[0]} characters");
                }
                break;

            case 'numeric':
                if ($value && !is_numeric($value)) {
                    self::addError($field, "$field must be numeric");
                }
                break;

            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    self::addError($field, "$field must be an integer");
                }
                break;

            case 'in':
                if ($value && !in_array($value, $params)) {
                    self::addError($field, "$field must be one of: " . implode(', ', $params));
                }
                break;

            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    self::addError($field, "$field must be a valid URL");
                }
                break;

            case 'date':
                if ($value && !strtotime($value)) {
                    self::addError($field, "$field must be a valid date");
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if ($value !== ($allData[$confirmField] ?? null)) {
                    self::addError($field, "$field confirmation does not match");
                }
                break;

            case 'unique':
                if ($value && isset($params[0])) {
                    $table = $params[0];
                    $column = $params[1] ?? $field;
                    $exceptId = $params[2] ?? null;

                    $db = Database::getInstance();
                    $sql = "SELECT COUNT(*) FROM $table WHERE $column = :value";
                    $queryParams = ['value' => $value];

                    if ($exceptId) {
                        $sql .= " AND id != :except_id";
                        $queryParams['except_id'] = $exceptId;
                    }

                    $count = $db->fetchColumn($sql, $queryParams);
                    if ($count > 0) {
                        self::addError($field, "$field already exists");
                    }
                }
                break;

            case 'alpha':
                if ($value && !ctype_alpha(str_replace(' ', '', $value))) {
                    self::addError($field, "$field must contain only letters");
                }
                break;

            case 'alphanumeric':
                if ($value && !ctype_alnum(str_replace(' ', '', $value))) {
                    self::addError($field, "$field must contain only letters and numbers");
                }
                break;
        }
    }

    private static function addError($field, $message) {
        if (!isset(self::$errors[$field])) {
            self::$errors[$field] = [];
        }
        self::$errors[$field][] = $message;
    }

    public static function getErrors() {
        return self::$errors;
    }

    public static function getFirstError($field = null) {
        if ($field) {
            return self::$errors[$field][0] ?? null;
        }

        foreach (self::$errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }

        return null;
    }

    public static function hasError($field = null) {
        if ($field) {
            return isset(self::$errors[$field]);
        }

        return !empty(self::$errors);
    }

    public static function sanitizeEmail($email) {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }

    public static function sanitizeString($string) {
        return htmlspecialchars(strip_tags(trim($string)), ENT_QUOTES, 'UTF-8');
    }

    public static function sanitizeInt($value) {
        return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function sanitizeUrl($url) {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
}
