<?php
/**
 * Repository for Identity Events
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
 * Handles database operations for identity events
 */
final class EventsRepository {
    
    private \wpdb $wpdb;
    private string $table_name;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'prep_ppc_anon_events';
    }
    
    /**
     * Track an event for an identity
     * 
     * @param string $anon_id The identity ID
     * @param string $event The event name
     * @param array $properties Event properties
     * @param int|null $user_id Optional user ID if linked
     * @return int|false The event ID on success, false on failure
     * @throws \InvalidArgumentException If parameters are invalid
     */
    public function track_event(string $anon_id, string $event, array $properties = [], ?int $user_id = null) {
        if (!$this->is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        $event = sanitize_text_field($event);
        if (empty($event) || strlen($event) > 128) {
            throw new \InvalidArgumentException("Invalid event name: {$event}");
        }
        
        $json_properties = null;
        if (!empty($properties)) {
            $json_properties = wp_json_encode($properties);
            if ($json_properties === false) {
                throw new \InvalidArgumentException("Cannot JSON encode event properties for event: {$event}");
            }
        }
        
        $now = current_time('mysql', true);
        
        $result = $this->wpdb->insert(
            $this->table_name,
            [
                'anon_id' => $anon_id,
                'user_id' => $user_id,
                'event' => $event,
                'properties' => $json_properties,
                'created_at' => $now
            ],
            [
                '%s', // anon_id
                '%d', // user_id
                '%s', // event
                '%s', // properties
                '%s'  // created_at
            ]
        );
        
        return $result !== false ? $this->wpdb->insert_id : false;
    }
    
    /**
     * Get events for an identity
     * 
     * @param string $anon_id The identity ID
     * @param int $limit Number of events to retrieve
     * @param int $offset Offset for pagination
     * @param string|null $event_filter Optional event name filter
     * @return array Array of event records
     */
    public function get_events(string $anon_id, int $limit = 50, int $offset = 0, ?string $event_filter = null): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        $where_clause = "WHERE anon_id = %s";
        $params = [$anon_id];
        
        if (!empty($event_filter)) {
            $where_clause .= " AND event = %s";
            $params[] = sanitize_text_field($event_filter);
        }
        
        $sql = "SELECT * FROM {$this->table_name} {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare($sql, ...$params),
            ARRAY_A
        );
        
        if (empty($results)) {
            return [];
        }
        
        // Decode JSON properties
        foreach ($results as &$event) {
            if (!empty($event['properties'])) {
                $decoded = json_decode($event['properties'], true);
                $event['properties'] = ($decoded !== null) ? $decoded : [];
            } else {
                $event['properties'] = [];
            }
        }
        
        return $results;
    }
    
    /**
     * Get event count for an identity
     * 
     * @param string $anon_id The identity ID
     * @param string|null $event_filter Optional event name filter
     * @return int Number of events
     */
    public function get_events_count(string $anon_id, ?string $event_filter = null): int {
        if (!$this->is_valid_uuid($anon_id)) {
            return 0;
        }
        
        $where_clause = "WHERE anon_id = %s";
        $params = [$anon_id];
        
        if (!empty($event_filter)) {
            $where_clause .= " AND event = %s";
            $params[] = sanitize_text_field($event_filter);
        }
        
        $sql = "SELECT COUNT(*) FROM {$this->table_name} {$where_clause}";
        
        return (int) $this->wpdb->get_var(
            $this->wpdb->prepare($sql, ...$params)
        );
    }
    
    /**
     * Get unique event names for an identity
     * 
     * @param string $anon_id The identity ID
     * @return array Array of unique event names
     */
    public function get_event_names(string $anon_id): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        return $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT DISTINCT event FROM {$this->table_name} WHERE anon_id = %s ORDER BY event",
                $anon_id
            )
        ) ?: [];
    }
    
    /**
     * Delete events for an identity
     * 
     * @param string $anon_id The identity ID
     * @param string|null $event_filter Optional event name to delete specific events
     * @return int Number of events deleted
     */
    public function delete_events(string $anon_id, ?string $event_filter = null): int {
        if (!$this->is_valid_uuid($anon_id)) {
            return 0;
        }
        
        $where = ['anon_id' => $anon_id];
        $where_format = ['%s'];
        
        if (!empty($event_filter)) {
            $where['event'] = sanitize_text_field($event_filter);
            $where_format[] = '%s';
        }
        
        $result = $this->wpdb->delete($this->table_name, $where, $where_format);
        
        return (int) $result;
    }
    
    /**
     * Delete a specific event by ID
     * 
     * @param int $event_id The event ID
     * @param string $anon_id The anonymous ID (for security)
     * @return bool True if event was deleted
     */
    public function delete_event_by_id(int $event_id, string $anon_id): bool {
        if ($event_id <= 0 || !$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        $result = $this->wpdb->delete(
            $this->table_name,
            [
                'id' => $event_id,
                'anon_id' => $anon_id
            ],
            ['%d', '%s']
        );
        
        return $result !== false && $result > 0;
    }
    
    /**
     * Get events by date range
     * 
     * @param string $anon_id The anonymous ID
     * @param string $start_date Start date (Y-m-d format)
     * @param string $end_date End date (Y-m-d format)
     * @param int $limit Number of events to retrieve
     * @param int $offset Offset for pagination
     * @return array Array of event records
     */
    public function get_events_by_date_range(string $anon_id, string $start_date, string $end_date, int $limit = 50, int $offset = 0): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} 
                 WHERE anon_id = %s 
                 AND created_at >= %s 
                 AND created_at <= %s 
                 ORDER BY created_at DESC 
                 LIMIT %d OFFSET %d",
                $anon_id,
                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59',
                $limit,
                $offset
            ),
            ARRAY_A
        );
        
        if (empty($results)) {
            return [];
        }
        
        // Decode JSON properties
        foreach ($results as &$event) {
            if (!empty($event['properties'])) {
                $decoded = json_decode($event['properties'], true);
                $event['properties'] = ($decoded !== null) ? $decoded : [];
            } else {
                $event['properties'] = [];
            }
        }
        
        return $results;
    }
    
    /**
     * Get event statistics for an identity
     * 
     * @param string $anon_id The identity ID
     * @return array Event statistics
     */
    public function get_event_stats(string $anon_id): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT event, COUNT(*) as count, MAX(created_at) as last_occurrence 
                 FROM {$this->table_name} 
                 WHERE anon_id = %s 
                 GROUP BY event 
                 ORDER BY count DESC, last_occurrence DESC",
                $anon_id
            ),
            ARRAY_A
        );
        
        return $results ?: [];
    }
    
    /**
     * Update user_id for events when identity is linked
     * 
     * @param string $anon_id The anonymous ID
     * @param int $user_id The user ID to link
     * @return int Number of events updated
     */
    public function link_events_to_user(string $anon_id, int $user_id): int {
        if (!$this->is_valid_uuid($anon_id) || $user_id <= 0) {
            return 0;
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            ['user_id' => $user_id],
            ['anon_id' => $anon_id, 'user_id' => null],
            ['%d'],
            ['%s', '%s']
        );
        
        return (int) $result;
    }
    
    /**
     * Get total events count across all identities
     * 
     * @return int Total number of event records
     */
    public function get_total_count(): int {
        return (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
    }
    
    /**
     * Clean up old events based on retention policy
     * 
     * @param int $days Number of days to retain
     * @return int Number of event records cleaned up
     */
    public function cleanup_old_events(int $days = 90): int {
        if ($days <= 0) {
            throw new \InvalidArgumentException("Days must be positive: {$days}");
        }
        
        $cutoff_date = date('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
        
        $deleted = $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE created_at < %s",
                $cutoff_date
            )
        );
        
        return (int) $deleted;
    }
    
    /**
     * Get events for admin list (across all identities)
     * 
     * @param int $limit Number of records per page
     * @param int $offset Offset for pagination
     * @param string $search Optional search term
     * @return array Array of event records
     */
    public function get_events_for_admin_list(int $limit = 20, int $offset = 0, string $search = ''): array {
        $where_clause = '';
        $search_term = '';
        
        if (!empty($search)) {
            $search_term = '%' . $this->wpdb->esc_like($search) . '%';
            $where_clause = $this->wpdb->prepare(
                " WHERE anon_id LIKE %s OR event LIKE %s OR user_id LIKE %s",
                $search_term,
                $search_term,
                $search_term
            );
        }
        
        $sql = "SELECT * FROM {$this->table_name}{$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare($sql, $limit, $offset),
            ARRAY_A
        );
        
        if (empty($results)) {
            return [];
        }
        
        // Decode JSON properties and add display data
        foreach ($results as &$event) {
            if (!empty($event['properties'])) {
                $decoded = json_decode($event['properties'], true);
                $event['properties'] = ($decoded !== null) ? $decoded : [];
                $event['properties_json'] = $event['properties']; // For admin display
            } else {
                $event['properties'] = [];
                $event['properties_json'] = [];
            }
        }
        
        return $results;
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