<?php
/**
 * Repository for Anonymous Identities
 * 
 * @package Preparing_Pets_Core\Identity\Services\Repositories
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Services\Repositories;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles database operations for anonymous identities
 */
final class IdentitiesRepository {
    private const TECHNICAL_FIELDS = [
        'color_depth',
        'has_touch',
        'has_webgl',
        'has_localstorage',
        'connection_type',
        'connection_downlink',
        'connection_rtt',
        'connection_save_data',
        'pixel_density',
        'hardware_concurrency',
        'device_memory',
        'max_touch_points',
        'pointer_primary',
        'hover_support',
        'screen_width',
        'screen_height',
        'viewport_width',
        'viewport_height',
    ];

    private \wpdb $wpdb;
    private string $table_name;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'prep_ppc_anon_identities';
    }
    
    /**
     * Create a new identity record
     * 
     * @param string $anon_id The identity ID
     * @param int|null $user_id Optional user ID to link
     * @param string|null $user_agent User agent string
     * @param string|null $ip_address IP address
     * @return bool True if created successfully
     * @throws \InvalidArgumentException If anon_id is invalid
     */
    public function create(string $anon_id, ?int $user_id = null, ?string $user_agent = null, ?string $ip_address = null): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        $now = current_time('mysql', true);
        // Store user agent and IP address in plain text for better analytics
        $ua_plain = $user_agent;
        $ip_plain = $ip_address;
        
        // Parse analytics data
        $analytics_data = $this->collect_analytics_data($user_agent, $ip_address);
        
        // Prepare data for insertion
        $data = array_merge([
            'anon_id' => $anon_id,
            'user_id' => $user_id,
            'created_at' => $now,
            'last_seen_at' => $now,
            'user_agent' => $ua_plain,
            'ip_address' => $ip_plain
        ], $analytics_data);
        
        // Prepare format array
        $formats = [
            '%s', // anon_id
            '%d', // user_id
            '%s', // created_at
            '%s', // last_seen_at
            '%s', // ua_hash
            '%s', // ip_hash
            '%s', // browser_name
            '%s', // browser_version
            '%s', // os_name
            '%s', // os_version
            '%s', // device_type
            '%d', // screen_width
            '%d', // screen_height
            '%d', // viewport_width
            '%d', // viewport_height
            '%s', // country_code
            '%s', // region
            '%s', // city
            '%s', // timezone
            '%s', // language
            '%s', // referrer_domain
            '%s', // landing_page
            '%s', // utm_source
            '%s', // utm_medium
            '%s', // utm_campaign
            '%s', // utm_term
            '%s', // utm_content
            '%d', // color_depth
            '%d', // has_touch
            '%d', // has_webgl
            '%d', // has_localstorage
            '%s', // connection_type
            '%f'  // pixel_density
        ];
        
        $result = $this->wpdb->insert($this->table_name, $data, $formats);
        
        return $result !== false;
    }
    
    /**
     * Get an identity by anonymous ID
     * 
     * @param string $anon_id The anonymous ID
     * @return array|null Identity data or null if not found
     */
    public function get_by_anon_id(string $anon_id): ?array {
        if (!$this->is_valid_uuid($anon_id)) {
            return null;
        }
        
        $result = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE anon_id = %s",
                $anon_id
            ),
            ARRAY_A
        );
        
        return $result ?: null;
    }
    
    /**
     * Get identities by user ID
     * 
     * @param int $user_id The user ID
     * @return array Array of identity records
     */
    public function get_by_user_id(int $user_id): array {
        if ($user_id <= 0) {
            throw new \InvalidArgumentException("User ID must be positive: {$user_id}");
        }
        
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE user_id = %d ORDER BY created_at DESC",
                $user_id
            ),
            ARRAY_A
        ) ?: [];
    }
    
    /**
     * Update last seen timestamp and optionally last page
     * 
     * @param string $anon_id The anonymous ID
     * @param string|null $last_page The last page URL (optional)
     * @return bool True if updated successfully
     */
    public function update_last_seen(string $anon_id, ?string $last_page = null): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        $now = current_time('mysql', true);
        
        $update_data = ['last_seen_at' => $now];
        $format = ['%s'];
        
        // Add last page if provided
        if ($last_page !== null) {
            $update_data['last_page'] = $last_page;
            $format[] = '%s';
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            $update_data,
            ['anon_id' => $anon_id],
            $format,
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Update technical capabilities for an identity
     * 
     * @param string $anon_id The anonymous ID
     * @param array $capabilities Technical capabilities data
     * @return bool True if updated successfully
     */
    public function update_technical_capabilities(string $anon_id, array $capabilities): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        $update_data = [];
        $format = [];
        
        // Map capabilities to database fields
        $map_int_fields = [
            'screen_width', 'screen_height', 'viewport_width', 'viewport_height',
            'color_depth', 'hardware_concurrency', 'max_touch_points', 'timezone_offset',
        ];

        foreach ($map_int_fields as $field) {
            if (isset($capabilities[$field]) && $capabilities[$field] !== null && $capabilities[$field] !== '') {
                $update_data[$field] = (int) $capabilities[$field];
                $format[] = '%d';
            }
        }

        $map_float_fields = ['pixel_density', 'connection_downlink'];
        foreach ($map_float_fields as $field) {
            if (isset($capabilities[$field]) && $capabilities[$field] !== null && $capabilities[$field] !== '') {
                $update_data[$field] = (float) $capabilities[$field];
                $format[] = '%f';
            }
        }

        $map_bool_fields = [
            'has_touch', 'has_webgl', 'has_localstorage', 'connection_save_data',
            'prefers_reduced_motion', 'prefers_reduced_transparency', 'is_online',
            'is_automation', 'bluetooth_available', 'usb_available', 'xr_available'
        ];
        foreach ($map_bool_fields as $field) {
            if (isset($capabilities[$field])) {
                $update_data[$field] = $capabilities[$field] ? 1 : 0;
                $format[] = '%d';
            }
        }

        if (isset($capabilities['connection_type'])) {
            $update_data['connection_type'] = $capabilities['connection_type'];
            $format[] = '%s';
        }

        if (isset($capabilities['connection_rtt'])) {
            $update_data['connection_rtt'] = (int) $capabilities['connection_rtt'];
            $format[] = '%d';
        }

        $map_string_fields = [
            'timezone', 'language', 'pointer_primary', 'pointer_alternate', 'hover_support',
            'ua_platform', 'prefers_color_scheme', 'prefers_contrast', 'display_mode',
            'notification_permission'
        ];
        foreach ($map_string_fields as $field) {
            if (isset($capabilities[$field]) && $capabilities[$field] !== '') {
                $update_data[$field] = sanitize_text_field($capabilities[$field]);
                $format[] = '%s';
            }
        }

        if (isset($capabilities['device_memory'])) {
            $update_data['device_memory'] = (int) $capabilities['device_memory'];
            $format[] = '%d';
        }

        if (!empty($capabilities['ua_brands'])) {
            $update_data['ua_brands'] = $capabilities['ua_brands'];
            $format[] = '%s';
        }

        if (!empty($capabilities['languages'])) {
            $update_data['languages'] = $capabilities['languages'];
            $format[] = '%s';
        }

        if (empty($update_data)) {
            return false;
        }

        $result = $this->wpdb->update(
            $this->table_name,
            $update_data,
            ['anon_id' => $anon_id],
            $format,
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Link identity to user
     * 
     * @param string $anon_id The identity ID
     * @param int $user_id The user ID to link
     * @return bool True if linked successfully
     */
    public function link_to_user(string $anon_id, int $user_id): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        if ($user_id <= 0) {
            throw new \InvalidArgumentException("User ID must be positive: {$user_id}");
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            ['user_id' => $user_id],
            ['anon_id' => $anon_id],
            ['%d'],
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Unlink user from identity
     * 
     * @param string $anon_id The identity ID
     * @return bool True if unlinked successfully
     */
    public function unlink_from_user(string $anon_id): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            ['user_id' => null],
            ['anon_id' => $anon_id],
            ['%d'],
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Delete an identity and related data
     * 
     * @param string $anon_id The anonymous ID
     * @return bool True if deleted successfully
     */
    public function delete(string $anon_id): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        // Delete related traits and events first
        $traits_table = $this->wpdb->prefix . 'prep_ppc_anon_traits';
        $events_table = $this->wpdb->prefix . 'prep_ppc_anon_events';
        
        $this->wpdb->delete($traits_table, ['anon_id' => $anon_id], ['%s']);
        $this->wpdb->delete($events_table, ['anon_id' => $anon_id], ['%s']);
        
        $result = $this->wpdb->delete(
            $this->table_name,
            ['anon_id' => $anon_id],
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Get identity count
     * 
     * @return int Total number of identities
     */
    public function get_count(string $search = '', string $filter = ''): int {
        $params = [];
        $where_clause = $this->build_admin_filters($search, $filter, $params);

        $sql = "SELECT COUNT(*) FROM {$this->table_name}{$where_clause}";

        if (!empty($params)) {
            return (int) $this->wpdb->get_var($this->wpdb->prepare($sql, $params));
        }

        return (int) $this->wpdb->get_var($sql);
    }
    
    /**
     * Get identities for admin list (paginated)
     * 
     * @param int $limit Number of records per page
     * @param int $offset Offset for pagination
     * @param string $search Optional search term
     * @param string $order_by Column to order by
     * @param string $order ASC or DESC
     * @return array Array of identity records
     */
    public function get_for_admin_list(int $limit = 20, int $offset = 0, string $search = '', string $order_by = 'created_at', string $order = 'DESC', string $filter = ''): array {
        $order_by = in_array($order_by, ['anon_id', 'user_id', 'created_at', 'last_seen_at']) ? $order_by : 'created_at';
        $order = in_array(strtoupper($order), ['ASC', 'DESC']) ? strtoupper($order) : 'DESC';

        $params = [];
        $where_clause = $this->build_admin_filters($search, $filter, $params);

        $sql = "SELECT * FROM {$this->table_name}{$where_clause} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";

        $params[] = $limit;
        $params[] = $offset;

        return $this->wpdb->get_results(
            $this->wpdb->prepare($sql, $params),
            ARRAY_A
        ) ?: [];
    }

    /**
     * Purge identities that have no technical data after a threshold
     *
     * @param int $older_than_timestamp UNIX timestamp; identities older than this are purged.
     * @param int $limit Maximum number of identities to purge in one run.
     * @return int Number of identities purged.
     */
    public function purge_non_js_identities(int $older_than_timestamp, int $limit = 250): int {
        if ($older_than_timestamp <= 0) {
            throw new \InvalidArgumentException('Purge cutoff timestamp must be positive.');
        }

        if ($limit <= 0) {
            throw new \InvalidArgumentException('Purge batch size must be positive.');
        }

        $cutoff = gmdate('Y-m-d H:i:s', $older_than_timestamp);
        $technical_null_condition = $this->build_technical_condition('IS NULL', 'AND');

        $sql = $this->wpdb->prepare(
            "SELECT anon_id FROM {$this->table_name} WHERE {$technical_null_condition} AND last_seen_at < %s LIMIT %d",
            $cutoff,
            $limit
        );

        $anon_ids = $this->wpdb->get_col($sql);

        if (empty($anon_ids)) {
            return 0;
        }

        $purged = 0;
        foreach ($anon_ids as $anon_id) {
            if ($this->delete($anon_id)) {
                $purged++;
            }
        }

        return $purged;
    }

    /**
     * Build WHERE clause for admin list queries.
     *
     * @param string $search Search term.
     * @param string $filter Filter value.
     * @param array $params Collected SQL parameters (passed by reference).
     * @return string SQL WHERE clause beginning with leading space or empty string when no filters apply.
     */
    private function build_admin_filters(string $search, string $filter, array &$params): string {
        $params = [];
        $clauses = [];

        if ($search !== '') {
            $search_like = '%' . $this->wpdb->esc_like($search) . '%';
            $clauses[] = '(anon_id LIKE %s OR CAST(user_id AS CHAR) LIKE %s)';
            $params[] = $search_like;
            $params[] = $search_like;
        }

        if ($filter === 'technicals_only') {
            $clauses[] = $this->build_technical_condition('IS NOT NULL', 'OR');
        } elseif ($filter === 'technicals_none') {
            $clauses[] = $this->build_technical_condition('IS NULL', 'AND');
        } elseif ($filter === 'linked_users') {
            $clauses[] = 'user_id IS NOT NULL';
        }

        if (empty($clauses)) {
            return '';
        }

        return ' WHERE ' . implode(' AND ', $clauses);
    }

    /**
     * Build SQL condition string for technical capability filters.
     *
     * @param string $comparison Comparison operator (`IS NULL` or `IS NOT NULL`).
     * @param string $glue Glue to join expressions (AND/OR).
     * @return string SQL fragment enclosed in parentheses.
     */
    private function build_technical_condition(string $comparison, string $glue): string {
        $expressions = [];

        foreach (self::TECHNICAL_FIELDS as $field) {
            $expressions[] = sprintf('%s %s', $field, $comparison);
        }

        return '(' . implode(sprintf(' %s ', $glue), $expressions) . ')';
    }
    
    /**
     * Clean up old identities based on retention policy
     * 
     * @param int $days Number of days to retain
     * @return int Number of identities cleaned up
     */
    public function cleanup_old_identities(int $days = 400): int {
        if ($days <= 0) {
            throw new \InvalidArgumentException("Days must be positive: {$days}");
        }
        
        $cutoff_date = date('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
        
        // Get anon_ids to delete
        $anon_ids = $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT anon_id FROM {$this->table_name} WHERE last_seen_at < %s",
                $cutoff_date
            )
        );
        
        if (empty($anon_ids)) {
            return 0;
        }
        
        // Delete related data first
        $traits_table = $this->wpdb->prefix . 'prep_ppc_anon_traits';
        $events_table = $this->wpdb->prefix . 'prep_ppc_anon_events';
        
        $placeholders = implode(',', array_fill(0, count($anon_ids), '%s'));
        
        $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$traits_table} WHERE anon_id IN ({$placeholders})",
                ...$anon_ids
            )
        );
        
        $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$events_table} WHERE anon_id IN ({$placeholders})",
                ...$anon_ids
            )
        );
        
        // Delete identities
        $deleted = $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE last_seen_at < %s",
                $cutoff_date
            )
        );
        
        return (int) $deleted;
    }
    
    /**
     * Collect analytics data from user agent and other sources
     * 
     * @param string|null $user_agent User agent string
     * @param string|null $ip_address IP address
     * @return array Analytics data for database insertion
     */
    private function collect_analytics_data(?string $user_agent, ?string $ip_address): array {
        $data = [];
        
        // Parse user agent for browser/device/OS info
        if ($user_agent) {
            $ua_data = $this->parse_user_agent($user_agent);
            $data = array_merge($data, $ua_data);
        }
        
        // Get location data from headers (if behind proxy/CDN)
        $location_data = $this->get_location_data();
        $data = array_merge($data, $location_data);
        
        // Get context data from request
        $context_data = $this->get_context_data();
        $data = array_merge($data, $context_data);
        
        // Set default values for fields not collected
        $defaults = [
            'browser_name' => null,
            'browser_version' => null,
            'os_name' => null,
            'os_version' => null,
            'device_type' => 'unknown',
            'screen_width' => null,
            'screen_height' => null,
            'viewport_width' => null,
            'viewport_height' => null,
            'country_code' => null,
            'region' => null,
            'city' => null,
            'timezone' => null,
            'language' => null,
            'referrer_domain' => null,
            'landing_page' => null,
            'utm_source' => null,
            'utm_medium' => null,
            'utm_campaign' => null,
            'utm_term' => null,
            'utm_content' => null,
            'color_depth' => null,
            'has_touch' => null,
            'has_webgl' => null,
            'has_localstorage' => null,
            'connection_type' => null,
            'pixel_density' => null
        ];
        
        return array_merge($defaults, $data);
    }
    
    /**
     * Parse user agent string for browser/device/OS information
     * 
     * @param string $user_agent User agent string
     * @return array Parsed data
     */
    private function parse_user_agent(string $user_agent): array {
        $data = [];
        
        // Browser detection
        if (preg_match('/Chrome\/([0-9\.]+)/', $user_agent, $matches)) {
            $data['browser_name'] = 'Chrome';
            $data['browser_version'] = $matches[1];
        } elseif (preg_match('/Firefox\/([0-9\.]+)/', $user_agent, $matches)) {
            $data['browser_name'] = 'Firefox';
            $data['browser_version'] = $matches[1];
        } elseif (preg_match('/Safari\/[0-9\.]+ Version\/([0-9\.]+)/', $user_agent, $matches)) {
            $data['browser_name'] = 'Safari';
            $data['browser_version'] = $matches[1];
        } elseif (preg_match('/Edg\/([0-9\.]+)/', $user_agent, $matches)) {
            $data['browser_name'] = 'Edge';
            $data['browser_version'] = $matches[1];
        }
        
        // OS detection
        if (preg_match('/Windows NT ([0-9\.]+)/', $user_agent, $matches)) {
            $data['os_name'] = 'Windows';
            $data['os_version'] = $this->map_windows_version($matches[1]);
        } elseif (preg_match('/Mac OS X ([0-9_\.]+)/', $user_agent, $matches)) {
            $data['os_name'] = 'macOS';
            $data['os_version'] = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Android ([0-9\.]+)/', $user_agent, $matches)) {
            $data['os_name'] = 'Android';
            $data['os_version'] = $matches[1];
        } elseif (preg_match('/iPhone OS ([0-9_]+)/', $user_agent, $matches)) {
            $data['os_name'] = 'iOS';
            $data['os_version'] = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Linux/', $user_agent)) {
            $data['os_name'] = 'Linux';
        }
        
        // Device type detection
        if (preg_match('/(Mobile|Android|iPhone|iPad|iPod)/', $user_agent)) {
            if (preg_match('/(iPad)/', $user_agent)) {
                $data['device_type'] = 'tablet';
            } else {
                $data['device_type'] = 'mobile';
            }
        } else {
            $data['device_type'] = 'desktop';
        }
        
        return $data;
    }
    
    /**
     * Map Windows NT version to friendly names
     * 
     * @param string $version NT version
     * @return string Friendly version
     */
    private function map_windows_version(string $version): string {
        $versions = [
            '10.0' => '10',
            '6.3' => '8.1',
            '6.2' => '8',
            '6.1' => '7',
            '6.0' => 'Vista',
            '5.1' => 'XP'
        ];
        
        return $versions[$version] ?? $version;
    }
    
    /**
     * Get location data from headers
     * 
     * @return array Location data
     */
    private function get_location_data(): array {
        $data = [];
        
        // Check for CloudFlare headers
        if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
            $data['country_code'] = sanitize_text_field($_SERVER['HTTP_CF_IPCOUNTRY']);
        }
        
        // Accept-Language header
        if (!empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $lang = sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE']);
            $lang = explode(',', $lang)[0]; // Take first preference
            $lang = explode(';', $lang)[0]; // Remove quality factor
            $data['language'] = substr($lang, 0, 10); // Limit length
        }
        
        return $data;
    }
    
    /**
     * Get context data from current request
     * 
     * @return array Context data
     */
    private function get_context_data(): array {
        $data = [];
        
        // Referrer domain
        if (!empty($_SERVER['HTTP_REFERER'])) {
            $referer = sanitize_text_field($_SERVER['HTTP_REFERER']);
            $parsed = parse_url($referer);
            if (!empty($parsed['host'])) {
                $data['referrer_domain'] = $parsed['host'];
            }
        }
        
        // Landing page (current request)
        if (!empty($_SERVER['REQUEST_URI'])) {
            $uri = sanitize_text_field($_SERVER['REQUEST_URI']);
            $data['landing_page'] = substr($uri, 0, 500); // Limit length
        }
        
        // UTM parameters from GET
        $utm_params = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        foreach ($utm_params as $param) {
            if (!empty($_GET[$param])) {
                $data[$param] = sanitize_text_field($_GET[$param]);
            }
        }
        
        // Client-side data (if passed via AJAX or form)
        $client_fields = [
            'screen_width', 'screen_height', 'viewport_width', 'viewport_height',
            'color_depth', 'has_touch', 'has_webgl', 'has_localstorage',
            'connection_type', 'connection_downlink', 'connection_rtt', 'connection_save_data',
            'pixel_density', 'timezone', 'timezone_offset', 'language', 'languages',
            'hardware_concurrency', 'device_memory', 'max_touch_points',
            'pointer_primary', 'pointer_alternate', 'hover_support',
            'ua_brands', 'ua_platform',
            'prefers_color_scheme', 'prefers_reduced_motion', 'prefers_contrast', 'prefers_reduced_transparency',
            'display_mode', 'notification_permission', 'is_online', 'is_automation',
            'bluetooth_available', 'usb_available', 'xr_available'
        ];
        
        foreach ($client_fields as $field) {
            if (isset($_POST[$field]) || isset($_GET[$field])) {
                $value = sanitize_text_field($_POST[$field] ?? $_GET[$field]);

                // Convert boolean strings
                if (in_array($field, ['has_touch', 'has_webgl', 'has_localstorage', 'connection_save_data', 'prefers_reduced_motion', 'prefers_reduced_transparency', 'is_online', 'is_automation', 'bluetooth_available', 'usb_available', 'xr_available'], true)) {
                    $data[$field] = ($value === 'true' || $value === '1') ? 1 : 0;
                } elseif (in_array($field, ['screen_width', 'screen_height', 'viewport_width', 'viewport_height', 'color_depth', 'hardware_concurrency', 'device_memory', 'max_touch_points', 'timezone_offset', 'connection_rtt'], true)) {
                    $data[$field] = (int) $value;
                } elseif (in_array($field, ['pixel_density', 'connection_downlink'], true)) {
                    $data[$field] = (float) $value;
                } else {
                    $data[$field] = $value;
                }
            }
        }
        
        return $data;
    }
    
    /**
     * Get single identity by user ID (first match)
     * 
     * @param int $user_id The user ID
     * @return array|null Identity data or null if not found
     */
    public function get_single_by_user_id(int $user_id): ?array {
        $result = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE user_id = %d LIMIT 1",
                $user_id
            ),
            ARRAY_A
        );
        
        return $result ?: null;
    }
    
    /**
     * Validate UUID format
     * 
     * @param string $uuid The UUID to validate
     * @return bool True if valid UUIDv4 format
     */
    private function is_valid_uuid(string $uuid): bool {
        return \Preparing_Pets\Core\Identity\Services\Cookies::is_valid_uuid($uuid);
    }
}
