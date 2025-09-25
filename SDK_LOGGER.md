# Logger SDK Documentation

## Overview

The Preparing Pets Core Logger SDK provides a standardized logging system for WordPress plugins. This system enables plugins to create structured, prefixed log entries with different severity levels while maintaining consistency across the plugin ecosystem.

**Key Features:**
- Structured logging with severity levels (info, warning, error)
- Customizable message prefixes for plugin identification
- PHP error_log() integration for WordPress compatibility
- Simple instantiation and usage patterns
- Consistent log formatting across all plugins
- PSR-4 compliant architecture

## Architecture Overview

### Core Components

1. **Logger Class** - Main logging implementation with severity levels
2. **Message Formatting** - Standardized log entry formatting with prefixes
3. **Error Log Integration** - Direct integration with PHP's error_log() function

### Logging Philosophy

**IMPORTANT**: The logging system follows **structured logging principles**:
- Consistent message formatting across all plugins
- Severity-based categorization (INFO, WARN, ERROR)
- Plugin identification through message prefixes
- WordPress-compatible error logging

## Basic Implementation

### 1. Basic Logger Usage

Create a logger instance for your plugin or component:

```php
use Preparing_Pets\Core\DB\Logger;

// Create logger with custom prefix
$logger = new Logger('[My Plugin]');

// Log informational messages
$logger->info('Plugin initialization started');
$logger->info('Configuration loaded successfully');

// Log warnings for non-critical issues
$logger->warning('Deprecated function usage detected');
$logger->warning('Missing optional configuration setting');

// Log errors for critical issues
$logger->error('Database connection failed');
$logger->error('Required dependency not found');
```

### 2. Plugin-Specific Loggers

Create dedicated loggers for different plugin components:

```php
use Preparing_Pets\Core\DB\Logger;

class MyPlugin {

    private Logger $main_logger;
    private Logger $db_logger;
    private Logger $api_logger;

    public function __construct() {
        // Create component-specific loggers
        $this->main_logger = new Logger('[My Plugin]');
        $this->db_logger = new Logger('[My Plugin DB]');
        $this->api_logger = new Logger('[My Plugin API]');

        $this->init();
    }

    public function init() {
        $this->main_logger->info('Plugin initialization started');

        try {
            $this->setup_database();
            $this->setup_api();

            $this->main_logger->info('Plugin initialization completed');

        } catch (Exception $e) {
            $this->main_logger->error('Plugin initialization failed: ' . $e->getMessage());
        }
    }

    private function setup_database() {
        $this->db_logger->info('Setting up database tables');

        // Database operations
        if ($this->create_tables()) {
            $this->db_logger->info('Database tables created successfully');
        } else {
            $this->db_logger->error('Failed to create database tables');
        }
    }

    private function setup_api() {
        $this->api_logger->info('Initializing API endpoints');

        // API setup
        if ($this->register_endpoints()) {
            $this->api_logger->info('API endpoints registered successfully');
        } else {
            $this->api_logger->warning('Some API endpoints failed to register');
        }
    }
}
```

### 3. Migration System Integration

The Logger class is designed to integrate seamlessly with the database migration system:

```php
use Preparing_Pets\Core\DB\BaseMigration;
use Preparing_Pets\Core\DB\Logger;

class V110_AddUserTable extends BaseMigration {

    public function targetVersion(): string {
        return '1.1.0';
    }

    protected function migrate(): void {
        // The migration system automatically provides $this->logger
        $this->logger->info('Starting user table creation migration');

        $table = $this->wpdb->prefix . 'my_plugin_users';
        $collate = $this->getCharsetCollate();

        $this->logger->info("Creating table: {$table}");

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_user_status (user_id, status)
        ) {$collate};";

        try {
            $this->dbDelta($sql);
            $this->logger->info("Table {$table} created successfully");

        } catch (Exception $e) {
            $this->logger->error("Failed to create table {$table}: " . $e->getMessage());
            throw $e;
        }

        $this->logger->info('User table creation migration completed');
    }

    public function canRun(\wpdb $wpdb, \Preparing_Pets\Core\DB\SchemaInspector $inspector): bool {
        $table = $wpdb->prefix . 'my_plugin_users';
        $can_run = !$inspector->tableExists($table);

        // Note: Logger not available in canRun() method
        // Use error_log() directly if needed for debugging
        if (!$can_run) {
            error_log("[My Plugin DB] Migration V110: Table {$table} already exists, skipping");
        }

        return $can_run;
    }
}
```

## Advanced Usage Examples

### Service Class Logging

```php
use Preparing_Pets\Core\DB\Logger;

class UserService {

    private Logger $logger;

    public function __construct() {
        $this->logger = new Logger('[User Service]');
    }

    public function createUser(array $userData): ?int {
        $this->logger->info('Creating new user');

        // Validate input
        if (empty($userData['email'])) {
            $this->logger->error('User creation failed: email is required');
            return null;
        }

        if ($this->userExists($userData['email'])) {
            $this->logger->warning("User creation skipped: email {$userData['email']} already exists");
            return null;
        }

        try {
            $user_id = $this->insertUser($userData);

            if ($user_id) {
                $this->logger->info("User created successfully with ID: {$user_id}");
                return $user_id;
            } else {
                $this->logger->error('User creation failed: database insertion returned false');
                return null;
            }

        } catch (Exception $e) {
            $this->logger->error('User creation failed: ' . $e->getMessage());
            return null;
        }
    }

    public function updateUserStatus(int $userId, string $status): bool {
        $this->logger->info("Updating user {$userId} status to: {$status}");

        $valid_statuses = ['active', 'inactive', 'pending', 'suspended'];

        if (!in_array($status, $valid_statuses)) {
            $this->logger->error("Invalid status '{$status}' for user {$userId}");
            return false;
        }

        try {
            $result = $this->updateUser($userId, ['status' => $status]);

            if ($result) {
                $this->logger->info("User {$userId} status updated successfully");
            } else {
                $this->logger->warning("User {$userId} status update returned false (may not exist)");
            }

            return $result;

        } catch (Exception $e) {
            $this->logger->error("Failed to update user {$userId} status: " . $e->getMessage());
            return false;
        }
    }
}
```

### API Integration Logging

```php
use Preparing_Pets\Core\DB\Logger;

class ExternalAPIClient {

    private Logger $logger;
    private string $api_base_url;

    public function __construct(string $api_base_url) {
        $this->logger = new Logger('[External API]');
        $this->api_base_url = $api_base_url;

        $this->logger->info("API client initialized for: {$api_base_url}");
    }

    public function fetchUserData(int $userId): ?array {
        $endpoint = "{$this->api_base_url}/users/{$userId}";

        $this->logger->info("Fetching user data from: {$endpoint}");

        $start_time = microtime(true);

        try {
            $response = wp_remote_get($endpoint, [
                'timeout' => 30,
                'headers' => [
                    'User-Agent' => 'MyPlugin/1.0.0',
                    'Accept' => 'application/json'
                ]
            ]);

            $duration = round((microtime(true) - $start_time) * 1000, 2);

            if (is_wp_error($response)) {
                $this->logger->error("API request failed after {$duration}ms: " . $response->get_error_message());
                return null;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);

            $this->logger->info("API request completed in {$duration}ms with status: {$status_code}");

            if ($status_code === 200) {
                $data = json_decode($body, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $this->logger->info("Successfully parsed user data for ID: {$userId}");
                    return $data;
                } else {
                    $this->logger->error("Failed to parse JSON response: " . json_last_error_msg());
                    return null;
                }
            } else {
                $this->logger->warning("API returned non-success status {$status_code} for user {$userId}");
                return null;
            }

        } catch (Exception $e) {
            $duration = round((microtime(true) - $start_time) * 1000, 2);
            $this->logger->error("API request exception after {$duration}ms: " . $e->getMessage());
            return null;
        }
    }
}
```

### Background Job Processing

```php
use Preparing_Pets\Core\DB\Logger;

class BackgroundProcessor {

    private Logger $logger;

    public function __construct() {
        $this->logger = new Logger('[Background Jobs]');
    }

    public function processBatch(array $items): array {
        $total_items = count($items);
        $processed = 0;
        $failed = 0;

        $this->logger->info("Starting batch processing of {$total_items} items");

        $start_time = time();

        foreach ($items as $index => $item) {
            $item_number = $index + 1;

            $this->logger->info("Processing item {$item_number}/{$total_items}: {$item['id']}");

            try {
                if ($this->processItem($item)) {
                    $processed++;

                    // Log progress every 10 items
                    if ($item_number % 10 === 0) {
                        $elapsed = time() - $start_time;
                        $this->logger->info("Progress: {$item_number}/{$total_items} processed ({$processed} successful, {$failed} failed) in {$elapsed}s");
                    }
                } else {
                    $failed++;
                    $this->logger->warning("Item processing returned false for: {$item['id']}");
                }

            } catch (Exception $e) {
                $failed++;
                $this->logger->error("Item processing failed for {$item['id']}: " . $e->getMessage());
            }
        }

        $total_time = time() - $start_time;

        $this->logger->info("Batch processing completed: {$processed} successful, {$failed} failed, {$total_time}s total");

        return [
            'processed' => $processed,
            'failed' => $failed,
            'total_time' => $total_time
        ];
    }

    private function processItem(array $item): bool {
        // Simulate processing time
        usleep(100000); // 100ms

        // Simulate occasional failures
        if (random_int(1, 20) === 1) {
            throw new Exception('Simulated processing error');
        }

        return true;
    }
}
```

## Logger Message Formatting

The Logger class automatically formats all messages with consistent structure:

### Message Format Structure

```
[PREFIX] [LEVEL] Message content

Examples:
[My Plugin] [INFO] Plugin initialization started
[My Plugin DB] [WARN] Table already exists, skipping creation
[User Service] [ERROR] Database connection failed: Connection timeout
```

### Log Level Indicators

- **[INFO]** - Informational messages for normal operation flow
- **[WARN]** - Warning messages for non-critical issues
- **[ERROR]** - Error messages for critical failures

### Prefix Conventions

Use descriptive, bracketed prefixes to identify log sources:

```php
// Plugin-level logging
$logger = new Logger('[My Plugin]');

// Component-specific logging
$db_logger = new Logger('[My Plugin DB]');
$api_logger = new Logger('[My Plugin API]');
$cache_logger = new Logger('[My Plugin Cache]');

// Service-specific logging
$user_logger = new Logger('[User Service]');
$email_logger = new Logger('[Email Service]');
$payment_logger = new Logger('[Payment Gateway]');

// Migration system (handled automatically)
$migration_logger = new Logger('[preparing_pets_my_plugin DB]');
```

## Integration with WordPress Debug System

The Logger integrates seamlessly with WordPress's debug logging system:

### WordPress Configuration

```php
// In wp-config.php - Enable debug logging
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false); // Don't display on frontend

// Optional: Custom log file location
define('WP_DEBUG_LOG', '/custom/path/to/debug.log');
```

### Log File Location

Logger messages appear in the WordPress debug log:
- Default location: `/wp-content/debug.log`
- Custom location: As defined in `WP_DEBUG_LOG`
- Server error log: If WordPress debug logging is disabled

### Log Filtering and Monitoring

```php
// Monitor specific log patterns
function monitor_plugin_logs() {
    $log_file = WP_CONTENT_DIR . '/debug.log';

    if (!file_exists($log_file)) {
        return;
    }

    $recent_logs = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $recent_logs = array_slice($recent_logs, -100); // Last 100 lines

    $error_count = 0;
    $warning_count = 0;

    foreach ($recent_logs as $line) {
        if (strpos($line, '[My Plugin]') !== false) {
            if (strpos($line, '[ERROR]') !== false) {
                $error_count++;
            } elseif (strpos($line, '[WARN]') !== false) {
                $warning_count++;
            }
        }
    }

    if ($error_count > 0 || $warning_count > 5) {
        // Alert administrators about issues
        error_log("[My Plugin Monitor] Found {$error_count} errors and {$warning_count} warnings in recent logs");
    }
}

// Run monitoring hourly
add_action('my_plugin_hourly_check', 'monitor_plugin_logs');
```

## Performance Considerations

### Efficient Logging Practices

```php
use Preparing_Pets\Core\DB\Logger;

class PerformantLogging {

    private Logger $logger;
    private bool $debug_mode;

    public function __construct() {
        $this->logger = new Logger('[Performance Test]');
        $this->debug_mode = defined('WP_DEBUG') && WP_DEBUG;
    }

    public function processLargeDataset(array $data): void {
        $total_items = count($data);

        $this->logger->info("Processing {$total_items} items");

        $start_time = microtime(true);
        $batch_size = 100;
        $processed = 0;

        foreach (array_chunk($data, $batch_size) as $batch_index => $batch) {
            $batch_start = microtime(true);

            try {
                $this->processBatch($batch);
                $processed += count($batch);

                $batch_time = microtime(true) - $batch_start;

                // Log progress periodically, not for every item
                if ($batch_index % 10 === 0 || $this->debug_mode) {
                    $elapsed = microtime(true) - $start_time;
                    $rate = $processed / $elapsed;

                    $this->logger->info(sprintf(
                        "Batch %d processed: %d/%d items (%.1f items/sec, %.2fs batch time)",
                        $batch_index + 1,
                        $processed,
                        $total_items,
                        $rate,
                        $batch_time
                    ));
                }

            } catch (Exception $e) {
                $this->logger->error("Batch {$batch_index} failed: " . $e->getMessage());
            }
        }

        $total_time = microtime(true) - $start_time;
        $final_rate = $processed / $total_time;

        $this->logger->info(sprintf(
            "Processing completed: %d items in %.2fs (%.1f items/sec)",
            $processed,
            $total_time,
            $final_rate
        ));
    }

    private function conditionalDebugLog(string $message): void {
        // Only log debug messages when in debug mode
        if ($this->debug_mode) {
            $this->logger->info("[DEBUG] {$message}");
        }
    }
}
```

### Memory-Efficient Logging

```php
class MemoryEfficientLogger {

    private Logger $logger;
    private array $log_buffer = [];
    private int $buffer_size = 50;

    public function __construct() {
        $this->logger = new Logger('[Memory Efficient]');

        // Flush buffer on shutdown
        add_action('shutdown', [$this, 'flush_buffer']);
    }

    public function buffer_log(string $level, string $message): void {
        $this->log_buffer[] = [
            'level' => $level,
            'message' => $message,
            'timestamp' => time()
        ];

        // Auto-flush when buffer is full
        if (count($this->log_buffer) >= $this->buffer_size) {
            $this->flush_buffer();
        }
    }

    public function flush_buffer(): void {
        if (empty($this->log_buffer)) {
            return;
        }

        $this->logger->info("Flushing " . count($this->log_buffer) . " buffered log entries");

        foreach ($this->log_buffer as $entry) {
            $formatted_message = "[BUFFERED] {$entry['message']} (logged at " . date('H:i:s', $entry['timestamp']) . ")";

            switch ($entry['level']) {
                case 'info':
                    $this->logger->info($formatted_message);
                    break;
                case 'warning':
                    $this->logger->warning($formatted_message);
                    break;
                case 'error':
                    $this->logger->error($formatted_message);
                    break;
            }
        }

        $this->log_buffer = [];
    }
}
```

## Error Handling and Debugging

### Exception Integration

```php
use Preparing_Pets\Core\DB\Logger;

class RobustService {

    private Logger $logger;

    public function __construct() {
        $this->logger = new Logger('[Robust Service]');
    }

    public function performOperation(array $params): bool {
        $operation_id = uniqid();

        $this->logger->info("Starting operation {$operation_id} with parameters: " . json_encode($params));

        try {
            $this->validateParameters($params);
            $this->logger->info("Operation {$operation_id}: Parameters validated successfully");

            $result = $this->executeOperation($params);

            if ($result) {
                $this->logger->info("Operation {$operation_id} completed successfully");
                return true;
            } else {
                $this->logger->warning("Operation {$operation_id} returned false result");
                return false;
            }

        } catch (InvalidArgumentException $e) {
            $this->logger->error("Operation {$operation_id} failed: Invalid parameters - " . $e->getMessage());
            return false;

        } catch (RuntimeException $e) {
            $this->logger->error("Operation {$operation_id} failed: Runtime error - " . $e->getMessage());
            return false;

        } catch (Exception $e) {
            $this->logger->error("Operation {$operation_id} failed: Unexpected error - " . $e->getMessage());
            $this->logger->error("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    private function validateParameters(array $params): void {
        if (empty($params['required_field'])) {
            throw new InvalidArgumentException('required_field is missing or empty');
        }

        if (!is_numeric($params['numeric_field'] ?? null)) {
            throw new InvalidArgumentException('numeric_field must be a number');
        }
    }

    private function executeOperation(array $params): bool {
        // Simulate operation that might fail
        if (random_int(1, 10) === 1) {
            throw new RuntimeException('Simulated operation failure');
        }

        return true;
    }
}
```

### Debug Mode Integration

```php
class DebugAwareLogger {

    private Logger $logger;
    private bool $debug_enabled;

    public function __construct(string $prefix) {
        $this->logger = new Logger($prefix);
        $this->debug_enabled = defined('WP_DEBUG') && WP_DEBUG;

        if ($this->debug_enabled) {
            $this->logger->info('Debug mode enabled - verbose logging active');
        }
    }

    public function debug(string $message): void {
        if ($this->debug_enabled) {
            $this->logger->info("[DEBUG] {$message}");
        }
    }

    public function trace(string $function_name, array $args = []): void {
        if ($this->debug_enabled) {
            $args_string = empty($args) ? '' : ' with args: ' . json_encode($args);
            $this->logger->info("[TRACE] Entering {$function_name}{$args_string}");
        }
    }

    public function benchmark(string $operation_name, callable $operation) {
        $start_time = microtime(true);

        $this->debug("Starting benchmark: {$operation_name}");

        try {
            $result = $operation();

            $duration = (microtime(true) - $start_time) * 1000;
            $this->logger->info("Benchmark {$operation_name}: {$duration}ms");

            return $result;

        } catch (Exception $e) {
            $duration = (microtime(true) - $start_time) * 1000;
            $this->logger->error("Benchmark {$operation_name} failed after {$duration}ms: " . $e->getMessage());
            throw $e;
        }
    }
}
```

## Best Practices

### Logging Guidelines

1. **Use Appropriate Log Levels**:
   - `info()` for normal operational messages
   - `warning()` for recoverable issues that need attention
   - `error()` for failures that prevent normal operation

2. **Provide Context**:
   - Include relevant IDs, parameters, and state information
   - Log both the start and completion of significant operations
   - Include timing information for performance-sensitive operations

3. **Be Consistent**:
   - Use standardized message formats within your plugin
   - Maintain consistent prefix naming conventions
   - Follow similar logging patterns across all components

4. **Avoid Sensitive Data**:
   - Never log passwords, API keys, or personal information
   - Sanitize or mask sensitive data before logging
   - Be mindful of data privacy regulations

### Message Design Principles

```php
// ✅ GOOD - Descriptive and contextual
$logger->info("User registration completed for email: user@example.com (ID: 123)");
$logger->warning("Cache miss for key 'user_preferences_123', falling back to database");
$logger->error("Payment processing failed for order #456: Gateway timeout after 30s");

// ❌ POOR - Vague and unhelpful
$logger->info("Done");
$logger->warning("Something went wrong");
$logger->error("Error occurred");
```

### Structured Logging Patterns

```php
class StructuredLogging {

    private Logger $logger;

    public function logUserAction(int $user_id, string $action, array $context = []): void {
        $message = "User {$user_id} performed action: {$action}";

        if (!empty($context)) {
            $message .= " | Context: " . json_encode($context);
        }

        $this->logger->info($message);
    }

    public function logPerformanceMetric(string $operation, float $duration, array $metadata = []): void {
        $message = "Performance: {$operation} completed in " . number_format($duration * 1000, 2) . "ms";

        if (!empty($metadata)) {
            $message .= " | Metadata: " . json_encode($metadata);
        }

        $this->logger->info($message);
    }

    public function logBusinessEvent(string $event, array $data): void {
        $message = "Business Event: {$event} | Data: " . json_encode($data);
        $this->logger->info($message);
    }
}
```

## Troubleshooting

### Common Issues

**Logs Not Appearing**
- Verify `WP_DEBUG` and `WP_DEBUG_LOG` are enabled in wp-config.php
- Check file permissions on the debug log file
- Confirm the Logger class is properly instantiated
- Verify namespace usage is correct

**Log File Growing Too Large**
- Implement log rotation policies
- Use conditional logging for high-frequency events
- Consider log level filtering in production environments
- Monitor disk space and implement cleanup procedures

**Performance Impact**
- Minimize logging in tight loops
- Use buffered logging for batch operations
- Avoid logging in frequently called functions
- Consider disabling debug-level logging in production

### Debug Information

```php
// Check logging system status
function debug_logging_system(): array {
    return [
        'wp_debug_enabled' => defined('WP_DEBUG') && WP_DEBUG,
        'wp_debug_log_enabled' => defined('WP_DEBUG_LOG') && WP_DEBUG_LOG,
        'log_file_location' => WP_CONTENT_DIR . '/debug.log',
        'log_file_exists' => file_exists(WP_CONTENT_DIR . '/debug.log'),
        'log_file_writable' => is_writable(WP_CONTENT_DIR . '/debug.log'),
        'logger_class_available' => class_exists('\Preparing_Pets\Core\DB\Logger')
    ];
}

// Test logger functionality
function test_logger(): void {
    $logger = new \Preparing_Pets\Core\DB\Logger('[Logger Test]');

    $logger->info('Logger test: INFO level message');
    $logger->warning('Logger test: WARNING level message');
    $logger->error('Logger test: ERROR level message');

    error_log('Logger test completed - check debug.log for entries');
}
```

---

**Remember**: The Logger SDK provides consistent, structured logging across all Preparing Pets plugins. Always use appropriate log levels and include sufficient context to make logs useful for debugging and monitoring.