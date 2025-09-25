/**
 * Admin JavaScript for Identity Management
 * 
 * @package Preparing_Pets_Core\Identity\Admin
 * @since 1.0.0
 * @author Preparing Pets
 */

(function($) {
    'use strict';

    // Global admin object
    window.PrepPpcIdentityAdmin = {
        
        /**
         * Initialize admin functionality
         */
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },
        
        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Cleanup button
            $(document).on('click', '#prep-ppc-run-cleanup', this.runCleanup);
            
            // Pepper rotation button
            $(document).on('click', '#prep-ppc-rotate-pepper', this.rotatePepper);
            
            // Delete identity buttons
            $(document).on('click', '.delete-identity-btn', this.deleteIdentity);
            
            // Bulk actions
            $(document).on('change', '#prep-ppc-bulk-action', this.handleBulkAction);
            $(document).on('click', '#prep-ppc-bulk-apply', this.applyBulkAction);
            
            // Search form enhancements
            $(document).on('submit', '.prep-ppc-search-form', this.enhanceSearch);
            
            // Copy UUID functionality
            $(document).on('click', '.prep-ppc-copy-uuid', this.copyUuid);
        },
        
        /**
         * Initialize tooltips and help text
         */
        initTooltips: function() {
            // Add help tooltips where needed
            $('.prep-ppc-help').tooltip({
                position: { my: "left+15 center", at: "right center" },
                content: function() {
                    return $(this).attr('data-help');
                }
            });
        },
        
        /**
         * Run manual cleanup process
         */
        runCleanup: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const originalText = $button.text();
            
            if (!confirm('Run manual cleanup process? This will remove old data based on your retention settings.')) {
                return;
            }
            
            $button.prop('disabled', true).text('Running Cleanup...');
            
            $.ajax({
                url: prepPpcIdentity.restUrl + 'admin/cleanup',
                method: 'POST',
                headers: {
                    'X-WP-Nonce': prepPpcIdentity.nonce
                },
                timeout: 60000, // 60 seconds
                success: function(response) {
                    if (response.success) {
                        PrepPpcIdentityAdmin.showNotice('success', 'Cleanup completed successfully. ' + 
                            'Removed: ' + response.data.identities + ' identities, ' +
                            response.data.events + ' events, ' + response.data.traits + ' traits.');
                    } else {
                        PrepPpcIdentityAdmin.showNotice('error', 'Cleanup failed: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    let message = 'Cleanup failed: ';
                    if (status === 'timeout') {
                        message += 'Request timed out. The cleanup may still be running in the background.';
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message += xhr.responseJSON.message;
                    } else {
                        message += error || 'Unknown error occurred';
                    }
                    PrepPpcIdentityAdmin.showNotice('error', message);
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Rotate hash pepper
         */
        rotatePepper: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const originalText = $button.text();
            
            if (!confirm(prepPpcIdentity.strings.confirmPepperRotation)) {
                return;
            }
            
            $button.prop('disabled', true).text('Rotating Pepper...');
            
            $.ajax({
                url: prepPpcIdentity.restUrl + 'admin/rotate-pepper',
                method: 'POST',
                headers: {
                    'X-WP-Nonce': prepPpcIdentity.nonce
                },
                success: function(response) {
                    if (response.success) {
                        PrepPpcIdentityAdmin.showNotice('success', 'Hash pepper rotated successfully.');
                    } else {
                        PrepPpcIdentityAdmin.showNotice('error', 'Pepper rotation failed: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    let message = 'Pepper rotation failed: ';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message += xhr.responseJSON.message;
                    } else {
                        message += error || 'Unknown error occurred';
                    }
                    PrepPpcIdentityAdmin.showNotice('error', message);
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Delete individual identity
         */
        deleteIdentity: function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const anonId = $button.data('anon-id');
            
            if (!confirm(prepPpcIdentity.strings.confirmDelete)) {
                return;
            }
            
            const $row = $button.closest('tr');
            $row.addClass('prep-ppc-loading');
            
            $.ajax({
                url: prepPpcIdentity.restUrl + 'identity/' + anonId,
                method: 'DELETE',
                headers: {
                    'X-WP-Nonce': prepPpcIdentity.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $row.fadeOut(300, function() {
                            $(this).remove();
                        });
                        PrepPpcIdentityAdmin.showNotice('success', 'Identity deleted successfully.');
                    } else {
                        PrepPpcIdentityAdmin.showNotice('error', 'Delete failed: ' + (response.data || 'Unknown error'));
                        $row.removeClass('prep-ppc-loading');
                    }
                },
                error: function(xhr, status, error) {
                    let message = 'Delete failed: ';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message += xhr.responseJSON.message;
                    } else {
                        message += error || 'Unknown error occurred';
                    }
                    PrepPpcIdentityAdmin.showNotice('error', message);
                    $row.removeClass('prep-ppc-loading');
                }
            });
        },
        
        /**
         * Handle bulk action selection changes
         */
        handleBulkAction: function() {
            const action = $(this).val();
            const $applyButton = $('#prep-ppc-bulk-apply');
            
            if (action === 'delete') {
                $applyButton.addClass('button-danger').text('Delete Selected');
            } else if (action === 'export') {
                $applyButton.removeClass('button-danger').text('Export Selected');
            } else {
                $applyButton.removeClass('button-danger').text('Apply');
            }
        },
        
        /**
         * Apply bulk actions
         */
        applyBulkAction: function(e) {
            e.preventDefault();
            
            const action = $('#prep-ppc-bulk-action').val();
            const selectedIds = $('input[name="anon_ids[]"]:checked').map(function() {
                return $(this).val();
            }).get();
            
            if (!action) {
                PrepPpcIdentityAdmin.showNotice('error', 'Please select an action.');
                return;
            }
            
            if (selectedIds.length === 0) {
                PrepPpcIdentityAdmin.showNotice('error', 'Please select at least one identity.');
                return;
            }
            
            if (action === 'delete') {
                if (!confirm(prepPpcIdentity.strings.confirmBulkDelete)) {
                    return;
                }
                
                PrepPpcIdentityAdmin.bulkDelete(selectedIds);
            } else if (action === 'export') {
                PrepPpcIdentityAdmin.bulkExport(selectedIds);
            }
        },
        
        /**
         * Perform bulk delete
         */
        bulkDelete: function(anonIds) {
            const $button = $('#prep-ppc-bulk-apply');
            const originalText = $button.text();
            
            $button.prop('disabled', true).text('Deleting...');
            
            $.ajax({
                url: prepPpcIdentity.restUrl + 'admin/bulk-delete',
                method: 'DELETE',
                headers: {
                    'X-WP-Nonce': prepPpcIdentity.nonce
                },
                data: {
                    anon_ids: anonIds
                },
                success: function(response) {
                    if (response.success) {
                        // Remove deleted rows
                        anonIds.forEach(function(id) {
                            $('input[value="' + id + '"]').closest('tr').fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                        
                        PrepPpcIdentityAdmin.showNotice('success', 'Deleted ' + response.data.deleted + ' identities successfully.');
                        
                        // Uncheck select all
                        $('#prep-ppc-select-all').prop('checked', false);
                        
                    } else {
                        PrepPpcIdentityAdmin.showNotice('error', 'Bulk delete failed: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    let message = 'Bulk delete failed: ';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message += xhr.responseJSON.message;
                    } else {
                        message += error || 'Unknown error occurred';
                    }
                    PrepPpcIdentityAdmin.showNotice('error', message);
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Perform bulk export
         */
        bulkExport: function(anonIds) {
            // Create a form and submit it to trigger download
            const $form = $('<form>', {
                method: 'POST',
                action: prepPpcIdentity.restUrl + 'admin/export',
                target: '_blank'
            });
            
            $form.append($('<input>', {
                type: 'hidden',
                name: '_wpnonce',
                value: prepPpcIdentity.nonce
            }));
            
            anonIds.forEach(function(id) {
                $form.append($('<input>', {
                    type: 'hidden',
                    name: 'anon_ids[]',
                    value: id
                }));
            });
            
            $form.appendTo('body').submit().remove();
            
            PrepPpcIdentityAdmin.showNotice('success', 'Export started. Download should begin shortly.');
        },
        
        /**
         * Enhance search form with validation
         */
        enhanceSearch: function(e) {
            const $form = $(this);
            const $input = $form.find('input[name="anon_id"]');
            const value = $input.val().trim();
            
            if (value && !PrepPpcIdentityAdmin.isValidUuid(value)) {
                e.preventDefault();
                PrepPpcIdentityAdmin.showNotice('error', 'Please enter a valid UUID format.');
                $input.focus();
                return false;
            }
        },
        
        /**
         * Copy UUID to clipboard
         */
        copyUuid: function(e) {
            e.preventDefault();
            
            const uuid = $(this).data('uuid');
            
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(uuid).then(function() {
                    PrepPpcIdentityAdmin.showNotice('success', 'UUID copied to clipboard!', 2000);
                });
            } else {
                // Fallback for older browsers
                const $temp = $('<input>').val(uuid).appendTo('body').select();
                document.execCommand('copy');
                $temp.remove();
                PrepPpcIdentityAdmin.showNotice('success', 'UUID copied to clipboard!', 2000);
            }
        },
        
        /**
         * Validate UUID format
         */
        isValidUuid: function(uuid) {
            const pattern = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
            return pattern.test(uuid);
        },
        
        /**
         * Show admin notice
         */
        showNotice: function(type, message, duration) {
            duration = duration || 5000;
            
            const $notice = $('<div>', {
                class: 'notice notice-' + type + ' is-dismissible prep-ppc-notice',
                html: '<p>' + message + '</p>'
            });
            
            // Add dismiss button
            $notice.append('<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button>');
            
            // Insert notice
            $('.wrap h1').first().after($notice);
            
            // Auto-hide success notices
            if (type === 'success' && duration > 0) {
                setTimeout(function() {
                    $notice.fadeOut(300, function() {
                        $(this).remove();
                    });
                }, duration);
            }
            
            // Handle dismiss button
            $notice.on('click', '.notice-dismiss', function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            });
            
            // Scroll to notice
            $('html, body').animate({
                scrollTop: $notice.offset().top - 100
            }, 300);
        },
        
        /**
         * Format numbers for display
         */
        formatNumber: function(num) {
            return new Intl.NumberFormat().format(num);
        },
        
        /**
         * Format dates for display
         */
        formatDate: function(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        },
        
        /**
         * Debounce function for search inputs
         */
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        PrepPpcIdentityAdmin.init();
        
        // Initialize select all functionality
        $(document).on('change', '#prep-ppc-select-all', function() {
            $('input[name="anon_ids[]"]').prop('checked', $(this).prop('checked'));
        });
        
        // Update select all when individual checkboxes change
        $(document).on('change', 'input[name="anon_ids[]"]', function() {
            const $checkboxes = $('input[name="anon_ids[]"]');
            const $selectAll = $('#prep-ppc-select-all');
            
            if ($checkboxes.length === $checkboxes.filter(':checked').length) {
                $selectAll.prop('checked', true).prop('indeterminate', false);
            } else if ($checkboxes.filter(':checked').length === 0) {
                $selectAll.prop('checked', false).prop('indeterminate', false);
            } else {
                $selectAll.prop('checked', false).prop('indeterminate', true);
            }
        });
        
        // Auto-refresh data every 30 seconds on overview page
        if ($('.prep-ppc-identity-overview').length > 0) {
            setInterval(function() {
                location.reload();
            }, 30000);
        }
    });

})(jQuery);