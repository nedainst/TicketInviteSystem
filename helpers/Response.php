<?php
/**
 * Response Helper
 * Standardized API responses
 */

class Response {
    /**
     * Send JSON response
     */
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        // Add security headers
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        
        $response = [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'timestamp' => date('c'),
            'data' => $data
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send success response
     */
    public static function success($message, $data = [], $statusCode = 200) {
        self::json([
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }
    
    /**
     * Send error response
     */
    public static function error($message, $errors = [], $statusCode = 400) {
        Logger::error('API Error', [
            'message' => $message,
            'errors' => $errors,
            'status_code' => $statusCode
        ]);
        
        self::json([
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }
    
    /**
     * Send validation error
     */
    public static function validationError($errors) {
        self::error('Validation failed', $errors, 422);
    }
    
    /**
     * Send not found error
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, [], 404);
    }
    
    /**
     * Send unauthorized error
     */
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, [], 401);
    }
    
    /**
     * Send forbidden error
     */
    public static function forbidden($message = 'Access forbidden') {
        self::error($message, [], 403);
    }
    
    /**
     * Send server error
     */
    public static function serverError($message = 'Internal server error') {
        self::error($message, [], 500);
    }
}

/**
 * Validator Helper
 * Advanced input validation
 */
class Validator {
    private $data;
    private $rules;
    private $errors = [];
    private $customMessages = [];
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    /**
     * Set validation rules
     */
    public function rules($rules) {
        $this->rules = $rules;
        return $this;
    }
    
    /**
     * Set custom error messages
     */
    public function messages($messages) {
        $this->customMessages = $messages;
        return $this;
    }
    
    /**
     * Validate data
     */
    public function validate() {
        foreach ($this->rules as $field => $rules) {
            $value = $this->data[$field] ?? null;
            $ruleList = explode('|', $rules);
            
            foreach ($ruleList as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Apply single rule
     */
    private function applyRule($field, $value, $rule) {
        // Parse rule and parameters
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $params = isset($parts[1]) ? explode(',', $parts[1]) : [];
        
        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, 'required');
                }
                break;
                
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'email');
                }
                break;
                
            case 'min':
                if (!empty($value) && strlen($value) < $params[0]) {
                    $this->addError($field, 'min', ['min' => $params[0]]);
                }
                break;
                
            case 'max':
                if (!empty($value) && strlen($value) > $params[0]) {
                    $this->addError($field, 'max', ['max' => $params[0]]);
                }
                break;
                
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    $this->addError($field, 'numeric');
                }
                break;
                
            case 'alpha':
                if (!empty($value) && !ctype_alpha($value)) {
                    $this->addError($field, 'alpha');
                }
                break;
                
            case 'alphanumeric':
                if (!empty($value) && !ctype_alnum($value)) {
                    $this->addError($field, 'alphanumeric');
                }
                break;
                
            case 'url':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, 'url');
                }
                break;
                
            case 'date':
                if (!empty($value) && !strtotime($value)) {
                    $this->addError($field, 'date');
                }
                break;
                
            case 'in':
                if (!empty($value) && !in_array($value, $params)) {
                    $this->addError($field, 'in', ['values' => implode(', ', $params)]);
                }
                break;
                
            case 'regex':
                if (!empty($value) && !preg_match($params[0], $value)) {
                    $this->addError($field, 'regex');
                }
                break;
        }
    }
    
    /**
     * Add error
     */
    private function addError($field, $rule, $params = []) {
        $message = $this->getErrorMessage($field, $rule, $params);
        $this->errors[$field][] = $message;
    }
    
    /**
     * Get error message
     */
    private function getErrorMessage($field, $rule, $params = []) {
        $key = "$field.$rule";
        
        if (isset($this->customMessages[$key])) {
            return $this->customMessages[$key];
        }
        
        $messages = [
            'required' => ucfirst($field) . ' wajib diisi',
            'email' => ucfirst($field) . ' harus berupa email yang valid',
            'min' => ucfirst($field) . ' minimal ' . ($params['min'] ?? 0) . ' karakter',
            'max' => ucfirst($field) . ' maksimal ' . ($params['max'] ?? 0) . ' karakter',
            'numeric' => ucfirst($field) . ' harus berupa angka',
            'alpha' => ucfirst($field) . ' hanya boleh berisi huruf',
            'alphanumeric' => ucfirst($field) . ' hanya boleh berisi huruf dan angka',
            'url' => ucfirst($field) . ' harus berupa URL yang valid',
            'date' => ucfirst($field) . ' harus berupa tanggal yang valid',
            'in' => ucfirst($field) . ' harus salah satu dari: ' . ($params['values'] ?? ''),
            'regex' => ucfirst($field) . ' format tidak valid'
        ];
        
        return $messages[$rule] ?? ucfirst($field) . ' tidak valid';
    }
    
    /**
     * Get errors
     */
    public function errors() {
        return $this->errors;
    }
    
    /**
     * Get first error
     */
    public function firstError($field = null) {
        if ($field) {
            return $this->errors[$field][0] ?? null;
        }
        
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0];
        }
        
        return null;
    }
}
