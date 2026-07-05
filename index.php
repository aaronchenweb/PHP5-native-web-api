<?php
/**
 * PHP5 Compatible Web API Application
 * A simple REST API example with basic CRUD operations
 * Compatible with PHP 5.3+
 */

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database configuration
class DatabaseConfig {
    private $host = 'localhost';
    private $dbname = 'php5_native_web_api_db';
    private $username = 'root';
    private $password = '0000';
    private $connection;
    
    public function getConnection() {
        if ($this->connection === null) {
            try {
                $this->connection = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->dbname,
                    $this->username,
                    $this->password
                );
                $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                throw new Exception('Database connection failed: ' . $e->getMessage());
            }
        }
        return $this->connection;
    }
}

// API Response helper class
class APIResponse {
    public static function success($data = null, $message = 'Success', $code = 200) {
        // PHP 5 compatible way to set response code
        if (function_exists('http_response_code')) {
            http_response_code($code);
        } else {
            header('HTTP/1.1 ' . $code . ' ' . self::getStatusText($code));
        }
        
        echo json_encode(array(
            'success' => true,
            'message' => $message,
            'data' => $data
        ));
        exit();
    }
    
    public static function error($message = 'Error occurred', $code = 400, $details = null) {
        // PHP 5 compatible way to set response code
        if (function_exists('http_response_code')) {
            http_response_code($code);
        } else {
            header('HTTP/1.1 ' . $code . ' ' . self::getStatusText($code));
        }
        
        echo json_encode(array(
            'success' => false,
            'message' => $message,
            'details' => $details
        ));
        exit();
    }
    
    private static function getStatusText($code) {
        $status = array(
            200 => 'OK',
            201 => 'Created',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            404 => 'Not Found',
            500 => 'Internal Server Error'
        );
        return isset($status[$code]) ? $status[$code] : 'Unknown';
    }
}

// Simple authentication class
class Auth {
    private static $apiKeys = array(
        'demo-key-123' => 'Demo User',
        'admin-key-456' => 'Admin User'
    );
    
    public static function authenticate() {
        // PHP 5 compatible way to get headers
        $headers = self::getRequestHeaders();
        $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
        
        if (empty($authHeader)) {
            APIResponse::error('Authorization header missing', 401);
        }
        
        // Extract API key from "Bearer token" format
        if (strpos($authHeader, 'Bearer ') === 0) {
            $apiKey = substr($authHeader, 7);
        } else {
            $apiKey = $authHeader;
        }
        
        if (!isset(self::$apiKeys[$apiKey])) {
            APIResponse::error('Invalid API key', 401);
        }
        
        return self::$apiKeys[$apiKey];
    }
    
    // PHP 5 compatible function to get request headers
    private static function getRequestHeaders() {
        if (function_exists('apache_request_headers')) {
            return apache_request_headers();
        }
        
        // Fallback for non-Apache servers
        $headers = array();
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$header] = $value;
            }
        }
        return $headers;
    }
}

// User model class
class User {
    private $db;
    
    public function __construct() {
        $database = new DatabaseConfig();
        $this->db = $database->getConnection();
    }
    
    public function getAll($limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("SELECT id, name, email, created_at FROM users LIMIT :limit OFFSET :offset");
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception('Failed to fetch users: ' . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $stmt = $this->db->prepare("SELECT id, name, email, created_at FROM users WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception('Failed to fetch user: ' . $e->getMessage());
        }
    }
    
    public function create($data) {
        try {
            $stmt = $this->db->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :password)");
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':email', $data['email']);
            
            // PHP 5 compatible password hashing
            $hashedPassword = $this->hashPassword($data['password']);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->execute();
            
            $userId = $this->db->lastInsertId();
            return $this->getById($userId);
        } catch (PDOException $e) {
            throw new Exception('Failed to create user: ' . $e->getMessage());
        }
    }
    
    public function update($id, $data) {
        try {
            $fields = array();
            $params = array(':id' => $id);
            
            if (isset($data['name'])) {
                $fields[] = 'name = :name';
                $params[':name'] = $data['name'];
            }
            
            if (isset($data['email'])) {
                $fields[] = 'email = :email';
                $params[':email'] = $data['email'];
            }
            
            if (empty($fields)) {
                throw new Exception('No fields to update');
            }
            
            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $this->getById($id);
        } catch (PDOException $e) {
            throw new Exception('Failed to update user: ' . $e->getMessage());
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception('Failed to delete user: ' . $e->getMessage());
        }
    }
    
    // PHP 5 compatible password hashing
    private function hashPassword($password) {
        if (function_exists('password_hash')) {
            // PHP 5.5+ 
            return password_hash($password, PASSWORD_DEFAULT);
        } else {
            // Fallback for PHP 5.3-5.4
            $salt = $this->generateSalt();
            return hash('sha256', $salt . $password);
        }
    }
    
    private function generateSalt() {
        return substr(md5(uniqid(rand(), true)), 0, 16);
    }
}

// Router class
class Router {
    private $routes = array();
    
    public function addRoute($method, $pattern, $callback) {
        $this->routes[] = array(
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'callback' => $callback
        );
    }
    
    public function handle() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove base path if needed (adjust according to your setup)
        $basePath = '/api';
        if (strpos($path, $basePath) === 0) {
            $path = substr($path, strlen($basePath));
        }
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $method) {
                $pattern = '#^' . $route['pattern'] . '$#';
                if (preg_match($pattern, $path, $matches)) {
                    array_shift($matches); // Remove full match
                    call_user_func_array($route['callback'], $matches);
                    return;
                }
            }
        }
        
        APIResponse::error('Endpoint not found', 404);
    }
}

// API Controllers
class UserController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function getUsers() {
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
            
            $users = $this->userModel->getAll($limit, $offset);
            APIResponse::success($users, 'Users retrieved successfully');
        } catch (Exception $e) {
            APIResponse::error($e->getMessage(), 500);
        }
    }
    
    public function getUser($id) {
        try {
            $user = $this->userModel->getById($id);
            if (!$user) {
                APIResponse::error('User not found', 404);
            }
            APIResponse::success($user, 'User retrieved successfully');
        } catch (Exception $e) {
            APIResponse::error($e->getMessage(), 500);
        }
    }
    
    public function createUser() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate required fields
            if (!isset($input['name']) || !isset($input['email']) || !isset($input['password'])) {
                APIResponse::error('Name, email, and password are required', 400);
            }
            
            // Validate email
            if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                APIResponse::error('Invalid email format', 400);
            }
            
            $user = $this->userModel->create($input);
            APIResponse::success($user, 'User created successfully', 201);
        } catch (Exception $e) {
            APIResponse::error($e->getMessage(), 500);
        }
    }
    
    public function updateUser($id) {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Check if user exists
            $existingUser = $this->userModel->getById($id);
            if (!$existingUser) {
                APIResponse::error('User not found', 404);
            }
            
            // Validate email if provided
            if (isset($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                APIResponse::error('Invalid email format', 400);
            }
            
            $user = $this->userModel->update($id, $input);
            APIResponse::success($user, 'User updated successfully');
        } catch (Exception $e) {
            APIResponse::error($e->getMessage(), 500);
        }
    }
    
    public function deleteUser($id) {
        try {
            // Check if user exists
            $existingUser = $this->userModel->getById($id);
            if (!$existingUser) {
                APIResponse::error('User not found', 404);
            }
            
            $this->userModel->delete($id);
            APIResponse::success(null, 'User deleted successfully');
        } catch (Exception $e) {
            APIResponse::error($e->getMessage(), 500);
        }
    }
}

// Initialize the application
try {
    // Create router
    $router = new Router();
    $userController = new UserController();
    
    // Public routes (no authentication required)
    $router->addRoute('GET', '/health', function() {
        APIResponse::success(array('status' => 'healthy', 'timestamp' => date('Y-m-d H:i:s')), 'API is running');
    });
    
    // Protected routes (authentication required)
    $router->addRoute('GET', '/users', function() use ($userController) {
        Auth::authenticate();
        $userController->getUsers();
    });
    
    $router->addRoute('GET', '/users/(\d+)', function($id) use ($userController) {
        Auth::authenticate();
        $userController->getUser($id);
    });
    
    $router->addRoute('POST', '/users', function() use ($userController) {
        Auth::authenticate();
        $userController->createUser();
    });
    
    $router->addRoute('PUT', '/users/(\d+)', function($id) use ($userController) {
        Auth::authenticate();
        $userController->updateUser($id);
    });
    
    $router->addRoute('DELETE', '/users/(\d+)', function($id) use ($userController) {
        Auth::authenticate();
        $userController->deleteUser($id);
    });
    
    // Handle the request
    $router->handle();
    
} catch (Exception $e) {
    APIResponse::error('Internal server error: ' . $e->getMessage(), 500);
}
?>