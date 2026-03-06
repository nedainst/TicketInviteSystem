<?php
/**
 * Database Performance Helper
 * Query caching, optimization, connection pooling
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $cache = [];
    private $cacheEnabled = true;
    private $cacheTTL = 300; // 5 minutes
    private $queryLog = [];
    
    /**
     * Singleton pattern for connection pooling
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Private constructor
     */
    private function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => true, // Connection pooling
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ]
            );
        } catch (PDOException $e) {
            Logger::error('Database connection failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Execute query with caching
     */
    public function query($sql, $params = [], $cache = false, $cacheTTL = null) {
        $startTime = microtime(true);
        $cacheKey = $this->getCacheKey($sql, $params);
        
        // Check cache
        if ($cache && $this->cacheEnabled && isset($this->cache[$cacheKey])) {
            $cacheData = $this->cache[$cacheKey];
            if (time() < $cacheData['expires']) {
                Logger::info('Query cache hit', ['sql' => $sql]);
                return $cacheData['data'];
            } else {
                unset($this->cache[$cacheKey]);
            }
        }
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetchAll();
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Log slow queries
            if ($executionTime > 100) {
                Logger::warning('Slow query detected', [
                    'sql' => $sql,
                    'params' => $params,
                    'execution_time' => $executionTime . 'ms'
                ]);
            }
            
            // Store in query log
            $this->queryLog[] = [
                'sql' => $sql,
                'params' => $params,
                'execution_time' => $executionTime,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            // Cache result
            if ($cache && $this->cacheEnabled) {
                $ttl = $cacheTTL ?? $this->cacheTTL;
                $this->cache[$cacheKey] = [
                    'data' => $result,
                    'expires' => time() + $ttl
                ];
            }
            
            return $result;
            
        } catch (PDOException $e) {
            Logger::error('Query execution failed', [
                'sql' => $sql,
                'params' => $params,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Execute INSERT/UPDATE/DELETE
     */
    public function execute($sql, $params = []) {
        $startTime = microtime(true);
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Clear relevant cache
            $this->clearCache();
            
            // Log query
            $this->queryLog[] = [
                'sql' => $sql,
                'params' => $params,
                'execution_time' => $executionTime,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            return [
                'success' => $result,
                'affected_rows' => $stmt->rowCount(),
                'last_insert_id' => $this->pdo->lastInsertId()
            ];
            
        } catch (PDOException $e) {
            Logger::error('Execute failed', [
                'sql' => $sql,
                'params' => $params,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }
    
    /**
     * Get cache key
     */
    private function getCacheKey($sql, $params) {
        return md5($sql . serialize($params));
    }
    
    /**
     * Clear cache
     */
    public function clearCache($pattern = null) {
        if ($pattern === null) {
            $this->cache = [];
        } else {
            foreach ($this->cache as $key => $value) {
                if (strpos($key, $pattern) !== false) {
                    unset($this->cache[$key]);
                }
            }
        }
    }
    
    /**
     * Enable/disable cache
     */
    public function setCacheEnabled($enabled) {
        $this->cacheEnabled = $enabled;
    }
    
    /**
     * Get query log
     */
    public function getQueryLog() {
        return $this->queryLog;
    }
    
    /**
     * Get query statistics
     */
    public function getQueryStats() {
        $totalQueries = count($this->queryLog);
        $totalTime = array_sum(array_column($this->queryLog, 'execution_time'));
        $avgTime = $totalQueries > 0 ? $totalTime / $totalQueries : 0;
        $slowQueries = array_filter($this->queryLog, function($log) {
            return $log['execution_time'] > 100;
        });
        
        return [
            'total_queries' => $totalQueries,
            'total_time' => round($totalTime, 2) . 'ms',
            'avg_time' => round($avgTime, 2) . 'ms',
            'slow_queries' => count($slowQueries),
            'cache_hits' => count($this->cache)
        ];
    }
    
    /**
     * Optimize table
     */
    public function optimizeTable($tableName) {
        try {
            $this->pdo->exec("OPTIMIZE TABLE " . $tableName);
            Logger::info('Table optimized', ['table' => $tableName]);
            return true;
        } catch (PDOException $e) {
            Logger::error('Table optimization failed', [
                'table' => $tableName,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Analyze table
     */
    public function analyzeTable($tableName) {
        try {
            $this->pdo->exec("ANALYZE TABLE " . $tableName);
            Logger::info('Table analyzed', ['table' => $tableName]);
            return true;
        } catch (PDOException $e) {
            Logger::error('Table analysis failed', [
                'table' => $tableName,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
