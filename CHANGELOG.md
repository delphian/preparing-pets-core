# Change Log

## Version CURRENT

## Version 1.2.6
- Expanded identity capabilities capture to include screen metrics, timezone, hardware, connection quality, preferences, and API availability signals
- Restored manual-only migration flow by removing automatic execution at runtime
- Enhanced Pending Migrations table to show target versions and migration file names with clearer column labels
- Exposed migration descriptions/file names via BaseMigration helpers to simplify pending migration display
- Adjusted migration status pipeline so `SchemaManager::getPendingMigrations()` now returns migration objects while status exports continue to expose version strings for compatibility.
- Refactored the Database admin tab into `Preparing_Pets\Core\DB\DB::render_admin_page()` with a shared view template and added migration descriptions to each pending row
- Adjusted Database tab table column widths and styling to better fit the new per-migration display

## Version 1.2.5
- Updated Identities list filter to support "Linked Users" view and renamed default option to "All"
- Identities table now labels the User column and displays linked user names with IDs
- Added operating system column to the Identities table for quick OS visibility

## Version 1.2.4
- Added technical capability filter dropdown to Identity admin list, including accurate pagination counts for "Technicals Only" and "Technicals None" views
- Expanded Technical Capabilities card in Identity Search & Inspect to surface every tracked capability field with clear empty-state messaging
- Clarified Identity setting help text to indicate technical capability capture requires JavaScript
- Added optional "Auto Purge Non JS Clients" setting that schedules hourly cron cleanup of 24+ hour identities lacking JavaScript technical data
- Added countdown messaging for auto purge along with an on-demand "Purge Now" tool that reports how many non-JS identities were removed
- Removed unused Hash Pepper rotation tool since identity data stores network values in plain text
- Moved scheduled cleanup status into the Manual Data Cleanup card with matching countdown styling
- Removed redundant System Status card from Identity tools

## Version 1.2.3
- Removed redundant V100_CreateIdentityTables migration - initial schema now handled exclusively by activation hook
- Cleaned up obsolete migration references and SQL update scripts for fresh install optimization
- Fixed uninstall.php table names to match actual schema (prep_ppc_anon_* instead of prep_ppc_identity_*)
- Added import/export functionality to Colors admin page with JSON backup/restore capabilities and copy-to-clipboard support

## Version 1.2.2
- Fixed PSR-4 compliance for database migration system by correcting namespace from `Preparing_Pets\Core\DB` to `Preparing_Pets\Core\DB\Migrations`
- Established feature-based migration organization as recommended best practice for better modularity and scalability
- Added support for both feature-based (`src/[Feature]/Migrations/`) and centralized (`src/Migrations/`) migration patterns in SDK
- Updated SDK documentation with clear guidance on migration organization approaches and their benefits
- Created migration templates demonstrating both feature-based and centralized approaches
- Added backward compatibility for migration history to handle namespace changes gracefully
- Updated plugin architecture rules to reflect PSR-4 compliant migration patterns with feature-based as preferred approach

## Version 1.2.1
- Removed the /examples directory, including example-plugin.php and all example migration files, as these are no longer needed.

## Version 1.2.0
- Refactored for full PSR-4 compliance.
- Changed menu priority from 1 to -100 to force display at top of Preparing Pets submenus.

## Version 1.1.0
- Removed verbose debug logging from migration system - eliminated "Starting migration using history table" and "Migration process completed" log messages for cleaner logs

## Version 1.0.19
- Fixed migration history table schema - added missing migration_file column to prevent "Unknown column 'migration_file'" errors during migration recording
- Improved Database admin tab Migration History table column layout - expanded Migration Class column to 35% width and reduced Target Version column to 10% for better readability
- Fixed Database admin tab migration success/error messages using WordPress notice classes that float to top - replaced with custom inline classes that stay in place
- Added "No pending migrations" message with custom styling for Database admin tab when no migrations are pending
- Removed SDK admin tab - SDK functionality is now documented through separate documentation files (SDK_DATABASE.md, SDK_IDENTITY.md, etc.)

## Version 1.0.18
- Fixed Database admin tab showing incorrect plugin version (1.0.17) for all plugins by using registered plugin versions instead of hardcoded core version
- Fixed JavaScript confirm dialog displaying literal '\n' characters instead of line breaks in migration warning popup
- Fixed critical migration system bug - changed migration execution logic from version-based to history-based to prevent migrations from being incorrectly skipped due to semantic version comparison issues with pre-release suffixes (e.g., 1.4.0a)
- Updated SDK_DATABASE.md documentation - corrected all migration examples to use proper $inspector parameter methods in canRun() instead of $this->wpdb properties that cause "Typed property must not be accessed before initialization" errors

## Version 1.0.17
- Fixed case sensitivity issue in Identity admin page file path (admin/ vs Admin/) that prevented plugin activation
- Fixed database schema SQL syntax errors by removing comments that confused dbDelta() function
- Fixed uninstall script to use correct table names (prep_ppc_anon_* instead of prep_ppc_identity_*)
- Fixed URL exclusion logic by removing empty string default that was overriding registered default values
- Enhanced is_excluded_url() method to accept optional URL parameter for better testing and debugging
- Removed default values from admin textarea to show actual stored values instead of fallback defaults
- Removed outdated "deactivate and reactivate" admin notice - database updates now handled via manual migrations in Database admin tab
- Added comprehensive uninstall.php file to properly remove all plugin data (options, database tables, scheduled events) when plugin is deleted
- Fixed URL formatting to consistently use paths from root (e.g., /wp-json/...) instead of full URLs with protocol and domain
- Implemented technical capabilities capture system with REST API endpoint for collecting device/browser capabilities (color depth, touch support, WebGL, localStorage, connection type, pixel density)
- Enhanced frontend JavaScript with automatic technical capabilities detection and manual capabilities recording methods
- Fixed REST API permission callbacks to properly check database option instead of filters
- Updated admin interface to clarify that "Allow Anonymous REST API" setting is required for technical capabilities capture

## Version 1.0.16
- Restored missing admin-side JavaScript and CSS assets for Colors and Identity features from ai-context backup
- Reorganized all assets to follow established PSR-4 directory structure (assets/js/, assets/css/) with proper naming conventions
- Fixed Identity admin asset enqueue paths and updated to use consistent file naming pattern
- Enhanced URL exclusion system with fast pattern matching: ^pattern (starts with), pattern$ (ends with), pattern (contains)
- Fixed Identity feature URL exclusions not being applied to REST API requests when REST tracking was enabled
- Connected Identity admin setting to REST API tracking filter for proper user control
- Added individual delete buttons for identity entries with REST API endpoint and proper error handling
- Added last_page column to identities table to track most recent page visited alongside existing landing_page tracking
- Fixed Identity Management URL exclusions not working on frontend by changing settings registration from admin_init to init hook
- Added /redirected-service-worker.php$ and /redirected-manifest.php$ to default URL exclusions for identity tracking
- Updated plugin architecture rules to specify proper settings registration timing (init for global access, admin_init for admin UI only)

## Version 1.0.15
- Implemented self-registration with migration SDK using 'prep_ppc' slug following documented pattern
- Migrated entire codebase to PSR-4 compliant directory structure (features/ -> src/) while preserving feature organization
- Updated SDK_DATABASE.md to recommend 'prep_xyz' slug format and dynamic version reading
- Removed hardcoded version from migration registration in favor of reading from plugin header
- Fixed SDK autodocumentation case sensitivity issue preventing main SDK.php file from being properly excluded from scanning
- Removed overly strict WP_PLUGIN_DIR security check causing false positives due to hosting environment symlink structures

## Version 1.0.14
- Fixed initial plugin installation to create complete database schema with user_agent and ip_address columns
- Implemented two-phase database approach: activation hook for initial installs, migration system for updates
- Added WordPress activation hook to create initial tables with complete schema during fresh plugin installations
- Enhanced Core SDK with unregistered plugin support for basic operations during activation hooks
- Protected migration operations (maybeMigrate, getPendingMigrations, isUpToDate) from unregistered plugin access
- Added getSchemaManagerForUnregisteredPlugin() method to allow setVersion() during activation
- Fixed hardcoded version numbers to dynamically read from plugin headers using get_plugin_data()
- Updated SDK documentation with comprehensive initial installation vs. update workflow
- Added admin notices for pending migrations that appear on all WordPress admin pages
- Fixed WordPress admin menu structure to properly display Database tab under Core settings

## Version 1.0.13
- Implemented authoritative migration history table system for precise migration tracking
- Consolidated all schema migrations (V100, V110, V120, V121) into single comprehensive migration
- Created migration history table with individual migration tracking by class name and execution timing
- Enhanced SchemaManager with migration history support and catch-22 resolution for table creation
- Simplified development workflow by eliminating multiple incremental migration files
- Maintained backward compatibility with legacy version tracking system during transition
- Converted identity tracking from hashed to plain text storage for better analytics and transparency
- created new plain text columns for user agent and IP address storage
- Updated identity profile page to display plain text network data instead of hashed values

## Version 1.0.12
- Enhanced identity profile page to display all captured data including privacy-protected hashed information
- Added Privacy & Security Data section to show user agent hash and IP address hash for debugging and analytics
- Improved identity profile completeness to ensure all captured data fields are visible to administrators
- Enhanced identity tracking to support all users, including logged-in users without anonymous history
- Added ensure_user_identity() method to create identity records for logged-in users automatically
- Implemented get_by_user_id() method in IdentitiesRepository for user-based identity lookup
- Enhanced on_user_login() method to create identities for users without existing anonymous identities
- Added track_user_session() method for comprehensive user session tracking and activity monitoring
- Improved user tracking coverage to ensure all site visitors are tracked regardless of login status

## Version 1.0.11
- Fixed critical PHP namespace issues across all identity feature files by adding global namespace prefix to WordPress functions
- Resolved PHP Fatal errors: "Call to undefined function is_pingback()" and similar namespace-related errors
- Updated IdentityService, Rest/Controller, Rest/Routes, and Services/Cookies classes with proper WordPress function calls
- Enhanced error handling and stability for identity tracking system
- Improved code reliability and compatibility with WordPress namespacing standards

## Version 1.0.10
- Fixed database migration system to properly update schema version when no migrations are needed (no-op migration scenario)
- Added detection and WordPress admin warnings for migrations that are ahead of current plugin version
- Corrected slug mismatch in CoreDBManager to use 'prep_ppc' instead of 'preparing-pets-core' for proper option key generation
- Created comprehensive SDK.md documentation for future developers with usage guidelines and best practices
- Updated SDK documentation to reflect actual static method usage patterns for identity tracking
- Refactored database migration system into reusable SDK with WordPress hook-based registration
- Added PluginMigrationManager for dynamic migration discovery and management
- Created BaseMigration class for easier migration implementation
- Enhanced Bootstrap with plugin-specific migration management and WordPress hook system
- Updated SDK documentation with complete migration usage examples following WordPress best practices

## Version 1.0.9
- Enhanced identity tracking to run only on frontend pages, preventing wp-cron.php and system request tracking
- Added configurable URL exclusion patterns for fine-grained control over tracking behavior
- Improved JavaScript SDK to respect frontend-only context and skip admin/system pages
- Reorganized identity settings: moved detailed settings to Identity Management page, kept only main enable toggle in Core Settings
- Added "Remove All Identity Data" tool with triple confirmation system for complete data deletion

## Version 1.0.8
- Implemented comprehensive Anonymous UUID Identity & Tracking SDK with database schema management system
- Added automatic database migration system with version-linked schema updates tied to plugin version numbers  
- Created dedicated analytics fields for browser, device, geographic, and technical data collection (country, timezone, UTM parameters, screen resolution, etc.)
- Established admin notice system for database update warnings with "Go to Plugins Page" functionality
- Added Identity management admin interface with enable/disable controls and JavaScript/PHP SDK integration

## Version 1.0.7
- Added frontend-only CSS file with reusable 5-area color system classes (pp-website, pp-section, pp-card, pp-button, pp-status)
- Frontend CSS classes now properly conditional on colors feature being enabled
- CSS classes and variables load consistently together for proper functionality
## Version 1.0.6
- Added theme color management feature with CSS variables injection and real-time preview interface
## Version 1.0.5
- Added SDK shortcodes class with version display functionality
- Improved SDK documentation display with separate tables per class and repeated headers
- Fixed shortcode registration timing and added security improvements with early plugin loading
## Version 1.0.4
- Added dynamic SDK class documentation system with PHPDoc extraction and naming convention validation
- Fixed SDK documentation display with proper code block formatting and resolved duplicate save button issue
## Version 1.0.3
- Added SDK framework with dynamic class loading and User Context management utilities
- Implemented standard submenu structure with tab navigation for Core, CSS Injection, and SDK features
## Version 1.0.2
- Fixed zipping of plugin to use standardized folder structure.
## Version 1.0.1
- Added CSS injection feature with frontend/admin textareas, enable/disable controls, and optional minification
## Version 1.0.0
- Initial plugin setup and file structure creation
