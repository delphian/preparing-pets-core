<?php
/**
 * Database admin tab view.
 *
 * @var array $pending_migrations
 * @var array $migration_history
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Database Management</h1>
    <p>Manage database migrations manually. <strong>Note:</strong> Migrations are now a manual process and must be invoked by the admin.</p>

    <div class="prep-ppc-database-section">
        <h2>Pending Migrations</h2>

        <?php if (!empty($pending_migrations)) : ?>
            <table class="wp-list-table widefat fixed striped prep-ppc-pending-table">
                <thead>
                    <tr>
                        <th>Plugin</th>
                        <th>Current DB Version</th>
                        <th>Current Plugin Version</th>
                        <th>Target Version</th>
                        <th>Migration File</th>
                        <th>Description</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_migrations as $plugin_data) : ?>
                        <?php
                        $db_version = $plugin_data['current_version'];
                        $plugin_version = $plugin_data['plugin_version'];
                        foreach ($plugin_data['actual_migrations'] as $migration) {
                            $target_version = method_exists($migration, 'targetVersion') ? $migration->targetVersion() : '';
                            $migration_file = method_exists($migration, 'getFileName') ? $migration->getFileName() : get_class($migration);
                            $migration_description = method_exists($migration, 'getDescription') ? $migration->getDescription() : '';
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html($plugin_data['plugin_slug']); ?></strong></td>
                                <td>
                                    <?php
                                    echo esc_html($db_version);
                                    if ($db_version === '0.0.0') {
                                        echo ' <em>(Initial install)</em>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo esc_html($plugin_version); ?></td>
                                <td><?php echo esc_html($target_version ?: '—'); ?></td>
                                <td><?php echo esc_html($migration_file ?: '—'); ?></td>
                                <td><?php echo esc_html($migration_description ?: '—'); ?></td>
                                <td><span class="dashicons dashicons-warning" style="color: #d63638;"></span> Pending</td>
                            </tr>
                            <?php
                        }
                        ?>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="prep-ppc-migration-actions" style="margin-top: 20px;">
                <form method="post" style="display: inline;">
                    <?php wp_nonce_field('prep_ppc_run_migrations', 'nonce'); ?>
                    <input type="hidden" name="action" value="prep_ppc_run_pending_migrations">
                    <button type="submit" class="button button-primary button-large" onclick="return confirm('⚠️ WARNING: This will run all pending database migrations.\n\nThis action cannot be undone and may modify database structure.\n\nAre you sure you want to continue?')">
                        <span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 5px;"></span>
                        Run All Pending Migrations
                    </button>
                </form>
                <p class="description">This will run all pending migrations for all registered plugins. <strong>This action cannot be undone.</strong></p>
            </div>
        <?php else : ?>
            <div class="prep-ppc-no-migrations">
                <p>No pending migrations.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="prep-ppc-database-section" style="margin-top: 40px;">
        <h2>Migration History</h2>

        <?php if (empty($migration_history)) : ?>
            <div class="prep-ppc-no-history">
                <p>No migration history found. Migrations will appear here after they are manually executed.</p>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped prep-ppc-history-table">
                <thead>
                    <tr>
                        <th>Plugin</th>
                        <th>Migration Class</th>
                        <th>Target Version</th>
                        <th>Completed At</th>
                        <th>Execution Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($migration_history as $migration) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($migration['plugin_slug']); ?></strong></td>
                            <td><code><?php echo esc_html($migration['migration_class']); ?></code></td>
                            <td><?php echo esc_html($migration['target_version']); ?></td>
                            <td><?php echo esc_html($migration['completed_at']); ?></td>
                            <td><?php echo esc_html($migration['execution_time_ms'] ? $migration['execution_time_ms'] . 'ms' : 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
