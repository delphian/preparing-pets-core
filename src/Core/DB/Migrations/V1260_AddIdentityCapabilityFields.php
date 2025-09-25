<?php
/**
 * Add extended identity capability fields.
 *
 * @package Preparing_Pets_Core\DB\Migrations
 * @since 1.2.6
 */

namespace Preparing_Pets\Core\DB\Migrations;

use Preparing_Pets\Core\DB\BaseMigration;
use Preparing_Pets\Core\DB\SchemaInspector;
use wpdb;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Migration to add expanded capability columns to the identity table.
 */
class V1260_AddIdentityCapabilityFields extends BaseMigration
{
    public function getDescription(): string
    {
        return 'Add extended identity capability columns';
    }

    /**
     * {@inheritdoc}
     */
    public function targetVersion(): string
    {
        return '1.2.6';
    }

    /**
     * {@inheritdoc}
     */
    protected function migrate(): void
    {
        $table = $this->wpdb->prefix . 'prep_ppc_anon_identities';
        $collate = $this->getCharsetCollate();

        $sql = "CREATE TABLE {$table} (
            anon_id CHAR(36) NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            last_seen_at DATETIME NOT NULL,

            ua_hash CHAR(64) NULL,
            ip_hash CHAR(64) NULL,

            user_agent TEXT NULL,
            ip_address VARCHAR(45) NULL,

            browser_name VARCHAR(50) NULL,
            browser_version VARCHAR(20) NULL,
            os_name VARCHAR(50) NULL,
            os_version VARCHAR(20) NULL,
            device_type ENUM('desktop', 'mobile', 'tablet', 'unknown') DEFAULT 'unknown',
            screen_width SMALLINT UNSIGNED NULL,
            screen_height SMALLINT UNSIGNED NULL,
            viewport_width SMALLINT UNSIGNED NULL,
            viewport_height SMALLINT UNSIGNED NULL,

            country_code CHAR(2) NULL,
            region VARCHAR(100) NULL,
            city VARCHAR(100) NULL,
            timezone VARCHAR(50) NULL,
            timezone_offset SMALLINT NULL,

            language VARCHAR(10) NULL,
            languages TEXT NULL,

            referrer_domain VARCHAR(255) NULL,
            landing_page VARCHAR(500) NULL,
            last_page VARCHAR(500) NULL,

            utm_source VARCHAR(100) NULL,
            utm_medium VARCHAR(50) NULL,
            utm_campaign VARCHAR(100) NULL,
            utm_term VARCHAR(100) NULL,
            utm_content VARCHAR(100) NULL,

            color_depth TINYINT UNSIGNED NULL,
            has_touch BOOLEAN DEFAULT NULL,
            has_webgl BOOLEAN DEFAULT NULL,
            has_localstorage BOOLEAN DEFAULT NULL,
            connection_type VARCHAR(20) NULL,
            connection_downlink DECIMAL(5,2) NULL,
            connection_rtt SMALLINT UNSIGNED NULL,
            connection_save_data BOOLEAN DEFAULT NULL,
            pixel_density DECIMAL(4,2) NULL,

            hardware_concurrency TINYINT UNSIGNED NULL,
            device_memory TINYINT UNSIGNED NULL,
            max_touch_points TINYINT UNSIGNED NULL,
            pointer_primary VARCHAR(20) NULL,
            pointer_alternate VARCHAR(20) NULL,
            hover_support VARCHAR(20) NULL,

            ua_brands TEXT NULL,
            ua_platform VARCHAR(100) NULL,

            prefers_color_scheme VARCHAR(20) NULL,
            prefers_reduced_motion BOOLEAN DEFAULT NULL,
            prefers_contrast VARCHAR(20) NULL,
            prefers_reduced_transparency BOOLEAN DEFAULT NULL,
            display_mode VARCHAR(20) NULL,
            notification_permission VARCHAR(20) NULL,
            is_online BOOLEAN DEFAULT NULL,
            is_automation BOOLEAN DEFAULT NULL,
            bluetooth_available BOOLEAN DEFAULT NULL,
            usb_available BOOLEAN DEFAULT NULL,
            xr_available BOOLEAN DEFAULT NULL,

            PRIMARY KEY (anon_id),
            KEY idx_user_id (user_id),
            KEY idx_created_at (created_at),
            KEY idx_last_seen_at (last_seen_at)
        ) {$collate};";

        $this->dbDelta($sql);
    }

    /**
     * {@inheritdoc}
     */
    public function canRun(wpdb $wpdb, SchemaInspector $inspector): bool
    {
        $table = $wpdb->prefix . 'prep_ppc_anon_identities';

        if (!$inspector->tableExists($table)) {
            return false;
        }

        return !$inspector->columnExists($table, 'hardware_concurrency');
    }
}
