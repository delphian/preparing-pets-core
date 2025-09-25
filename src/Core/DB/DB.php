<?php

namespace Preparing_Pets\Core\DB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database admin tab renderer.
 *
 * Handles the Database tab output, manual migration execution, and
 * presentation of pending migrations and migration history in the
 * Preparing Pets Core admin experience.
 *
 * @package Preparing_Pets_Core\DB
 * @since 1.2.6
 */
class DB
{
    private static ?DB $instance = null;

    private string $plugin_file;

    private string $style_path = 'src/Core/DB/assets/css/preparing-pets-core-admin-database.css';

    private string $view_file;

    /**
     * Constructor wires up reusable paths so the class mirrors other feature patterns.
     *
     * @since 1.2.6
     */
    public function __construct()
    {
        $this->plugin_file = dirname(__DIR__, 3) . '/preparing-pets-core.php';
        $this->view_file = __DIR__ . '/views/database-admin-tab.php';
    }

    /**
     * Retrieve singleton instance.
     *
     * @return DB
     */
    public static function getInstance(): DB
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Render the database administration tab using the shared view template.
     *
     * @return void
     */
    public static function render_admin_page(): void
    {
        self::getInstance()->renderPage();
    }

    /**
     * Enqueue assets, run migrations when requested, and pass data to the view.
     *
     * @return void
     */
    private function renderPage(): void
    {
        wp_enqueue_style(
            'preparing-pets-core-admin-database',
            plugins_url($this->style_path, $this->plugin_file),
            [],
            filemtime(plugin_dir_path($this->plugin_file) . $this->style_path)
        );

        $migration_manager = PluginMigrationManager::getInstance();

        if ($this->isRunPendingMigrationsRequest()) {
            $this->handleRunPendingMigrations($migration_manager);
        }

        $pending_migrations = $this->getPendingMigrations($migration_manager);
        $migration_history = $this->getMigrationHistory();

        require $this->view_file;
    }

    /**
     * Determine whether the current request should trigger migration execution.
     *
     * @return bool
     */
    private function isRunPendingMigrationsRequest(): bool
    {
        return isset($_POST['action']) && $_POST['action'] === 'prep_ppc_run_pending_migrations';
    }

    /**
     * Execute all pending migrations when triggered by the admin form.
     *
     * @param PluginMigrationManager $migration_manager Migration manager instance.
     * @return void
     */
    private function handleRunPendingMigrations(PluginMigrationManager $migration_manager): void
    {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'prep_ppc_run_migrations') || !current_user_can('manage_options')) {
            wp_die('Security check failed');
        }

        try {
            $registered_plugins = $migration_manager->getRegisteredPlugins();

            foreach ($registered_plugins as $plugin_slug) {
                $schema_manager = $migration_manager->getSchemaManager($plugin_slug);
                if (!$schema_manager) {
                    continue;
                }

                global $wpdb;
                $schema_manager->maybeMigrate($wpdb);
            }

            echo '<div class="prep-ppc-migration-success"><p><strong>Success!</strong> All pending migrations completed successfully.</p></div>';
        } catch (\Exception $exception) {
            echo '<div class="prep-ppc-migration-error"><p><strong>Error:</strong> Migration failed: ' . esc_html($exception->getMessage()) . '</p></div>';
        }
    }

    /**
     * Build an array describing all pending migrations grouped by plugin.
     *
     * @param PluginMigrationManager $migration_manager Migration manager instance.
     * @return array<int, array<string, mixed>>
     */
    private function getPendingMigrations(PluginMigrationManager $migration_manager): array
    {
        $pending_migrations = [];
        $registered_plugins = $migration_manager->getRegisteredPlugins();

        foreach ($registered_plugins as $plugin_slug) {
            $schema_manager = $migration_manager->getSchemaManager($plugin_slug);
            if (!$schema_manager) {
                continue;
            }

            $actual_pending_migrations = $schema_manager->getPendingMigrations();
            if (empty($actual_pending_migrations)) {
                continue;
            }

            $current_version = get_option($schema_manager::optionKey($plugin_slug), '0.0.0');
            $plugin_version = $migration_manager->getPluginVersion($plugin_slug) ?? '0.0.0';

            $pending_migrations[] = [
                'plugin_slug' => $plugin_slug,
                'current_version' => $current_version,
                'plugin_version' => $plugin_version,
                'actual_migrations' => $actual_pending_migrations,
            ];
        }

        return $pending_migrations;
    }

    /**
     * Retrieve recent migration history entries.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getMigrationHistory(): array
    {
        global $wpdb;
        $history_table = $wpdb->prefix . 'prep_ppc_migration_history';

        if (!$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $history_table))) {
            return [];
        }

        $results = $wpdb->get_results(
            "SELECT * FROM `{$history_table}` ORDER BY completed_at DESC LIMIT 50",
            ARRAY_A
        );

        return $results ?: [];
    }
}
