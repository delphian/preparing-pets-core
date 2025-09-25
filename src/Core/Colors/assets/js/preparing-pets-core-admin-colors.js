/**
 * Colors Admin JavaScript
 * 
 * Handles color picker initialization and real-time preview updates
 * for the theme colors management interface.
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.6
 */

(function($) {
    'use strict';
    
    /**
     * Initialize collapsible sections
     */
    function initializeCollapsibleSections() {
        $('.collapsible-header').on('click', function() {
            const $header = $(this);
            const $content = $header.next('.collapsible-content');
            const $section = $header.closest('.color-area-section');
            const area = $header.data('area');
            
            // Toggle expanded state
            $header.toggleClass('expanded');
            $content.toggleClass('expanded');
            $section.toggleClass('expanded');
            
            // Save expanded state in localStorage
            const expandedSections = JSON.parse(localStorage.getItem('preparing-pets-expanded-sections') || '{}');
            expandedSections[area] = $header.hasClass('expanded');
            localStorage.setItem('preparing-pets-expanded-sections', JSON.stringify(expandedSections));
        });
        
        // Restore any explicitly expanded sections from localStorage
        const expandedSections = JSON.parse(localStorage.getItem('preparing-pets-expanded-sections') || '{}');
        
        $('.collapsible-header').each(function() {
            const $header = $(this);
            const $content = $header.next('.collapsible-content');
            const $section = $header.closest('.color-area-section');
            const area = $header.data('area');
            
            // Only expand if explicitly set to expanded in localStorage
            if (expandedSections[area] === true) {
                $header.addClass('expanded');
                $content.addClass('expanded');
                $section.addClass('expanded');
            }
            // Otherwise, sections remain collapsed by default (via CSS)
        });
    }
    
    /**
     * Initialize color pickers and preview functionality
     */
    function initializeColorPickers() {
        $('.preparing-pets-color-picker').each(function() {
            const $input = $(this);
            const defaultColor = $input.data('default-color');
            
            $input.wpColorPicker({
                defaultColor: defaultColor,
                change: function(event, ui) {
                    // Add small delay to ensure input value is updated
                    setTimeout(updatePreview, 10);
                },
                clear: function() {
                    setTimeout(updatePreview, 50);
                }
            });
            
            // Also listen for input changes to catch all updates
            $input.on('input change', function() {
                updatePreview();
            });
        });
    }
    
    /**
     * Update the live preview with current color values
     */
    function updatePreview() {
        const colors = {};
        
        // Collect all current color values
        $('.preparing-pets-color-picker').each(function() {
            const $input = $(this);
            const name = $input.attr('name');
            const colorKey = name.match(/\[([^\]]+)\]/);
            
            if (colorKey && colorKey[1]) {
                // Get the current value from the input (most reliable)
                let value = $input.val();
                
                // Fallback to default if still no value
                if (!value || value === '') {
                    value = $input.data('default-color');
                }
                
                // Add the color if we have a value
                if (value && value !== '') {
                    colors[colorKey[1]] = value;
                }
            }
        });
        
        // Generate CSS variables
        let css = ':root {';
        for (const [key, color] of Object.entries(colors)) {
            // Add any non-empty color value
            if (color && color !== '') {
                css += `--preparing-pets-${key}: ${color};`;
            }
        }
        css += '}';
        
        // Generate reusable CSS classes for the 5-area system
        css += `
        /* Website Classes */
        .pp-website { position: relative; }
        .pp-website-bg-primary { background: var(--preparing-pets-website-background-primary) !important; }
        .pp-website-bg-secondary { background: var(--preparing-pets-website-background-secondary) !important; }
        .pp-website-border-primary { border-color: var(--preparing-pets-website-border-primary) !important; }
        .pp-website-border-secondary { border-color: var(--preparing-pets-website-border-secondary) !important; }
        .pp-website-border-primary-bottom { border-bottom: 2px solid var(--preparing-pets-website-border-primary) !important; }
        .pp-website-text-primary { color: var(--preparing-pets-website-text-primary) !important; }
        .pp-website-text-secondary { color: var(--preparing-pets-website-text-secondary) !important; }
        .pp-website-header-primary { color: var(--preparing-pets-website-header-primary) !important; }
        .pp-website-header-secondary { color: var(--preparing-pets-website-header-secondary) !important; }
        
        /* Section Classes */
        .pp-section { position: relative; }
        .pp-section-bg-primary { background: var(--preparing-pets-section-background-primary) !important; }
        .pp-section-bg-secondary { background: var(--preparing-pets-section-background-secondary) !important; }
        .pp-section-border-primary { border: 1px solid var(--preparing-pets-section-border-primary) !important; }
        .pp-section-border-secondary { border: 1px solid var(--preparing-pets-section-border-secondary) !important; }
        .pp-section-text-primary { color: var(--preparing-pets-section-text-primary) !important; }
        .pp-section-text-secondary { color: var(--preparing-pets-section-text-secondary) !important; }
        .pp-section-header-primary { color: var(--preparing-pets-section-header-primary) !important; }
        .pp-section-header-secondary { color: var(--preparing-pets-section-header-secondary) !important; }
        
        /* Card Classes */
        .pp-card { position: relative; }
        .pp-card-bg-primary { background: var(--preparing-pets-card-background-primary) !important; }
        .pp-card-bg-secondary { background: var(--preparing-pets-card-background-secondary) !important; }
        .pp-card-border-primary { border: 1px solid var(--preparing-pets-card-border-primary) !important; }
        .pp-card-border-secondary { border: 1px solid var(--preparing-pets-card-border-secondary) !important; }
        .pp-card-text-primary { color: var(--preparing-pets-card-text-primary) !important; }
        .pp-card-text-secondary { color: var(--preparing-pets-card-text-secondary) !important; }
        .pp-card-header-primary { color: var(--preparing-pets-card-header-primary) !important; }
        .pp-card-header-secondary { color: var(--preparing-pets-card-header-secondary) !important; }
        
        /* Button Classes */
        .pp-button { position: relative; }
        .pp-button-bg-primary { background: var(--preparing-pets-button-background-primary) !important; }
        .pp-button-bg-secondary { background: var(--preparing-pets-button-background-secondary) !important; }
        .pp-button-border-primary { border: 1px solid var(--preparing-pets-button-border-primary) !important; }
        .pp-button-border-secondary { border: 1px solid var(--preparing-pets-button-border-secondary) !important; }
        .pp-button-text-primary { color: var(--preparing-pets-button-text-primary) !important; }
        .pp-button-text-secondary { color: var(--preparing-pets-button-text-secondary) !important; }
        .pp-button-header-primary { color: var(--preparing-pets-button-header-primary) !important; }
        .pp-button-header-secondary { color: var(--preparing-pets-button-header-secondary) !important; }
        
        /* Status Classes */
        .pp-status { position: relative; }
        .pp-status-bg-primary { background: var(--preparing-pets-status-background-primary) !important; }
        .pp-status-bg-secondary { background: var(--preparing-pets-status-background-secondary) !important; }
        .pp-status-border-primary { border: 1px solid var(--preparing-pets-status-border-primary) !important; }
        .pp-status-border-secondary { border: 1px solid var(--preparing-pets-status-border-secondary) !important; }
        .pp-status-text-primary { color: var(--preparing-pets-status-text-primary) !important; }
        .pp-status-text-secondary { color: var(--preparing-pets-status-text-secondary) !important; }
        .pp-status-header-primary { color: var(--preparing-pets-status-header-primary) !important; }
        .pp-status-header-secondary { color: var(--preparing-pets-status-header-secondary) !important; }
        
        /* Typography Size Classes */
        .pp-text-size-large { font-size: 24px !important; }
        .pp-text-size-medium { font-size: 20px !important; }
        .pp-text-size-small { font-size: 16px !important; }
        
        /* Preview-specific layout styles */
        #preparing-pets-color-preview .preview-container {
            border-radius: 8px;
            overflow: hidden;
        }
        
        #preparing-pets-color-preview .preview-page {
            padding: 20px;
            min-height: 400px;
        }
        
        #preparing-pets-color-preview .preview-header {
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        #preparing-pets-color-preview .preview-title {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        
        #preparing-pets-color-preview .preview-nav {
            display: flex;
            gap: 15px;
        }
        
        #preparing-pets-color-preview .preview-link {
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        #preparing-pets-color-preview .preview-link:hover {
            background: var(--preparing-pets-section-background-primary);
        }
        
        #preparing-pets-color-preview .preview-section {
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        #preparing-pets-color-preview .preview-heading {
            margin: 0 0 15px 0;
            font-size: 20px;
        }
        
        #preparing-pets-color-preview .preview-text {
            margin: 0 0 10px 0;
        }
        
        #preparing-pets-color-preview .preview-text-secondary {
            margin: 0 0 15px 0;
        }
        
        #preparing-pets-color-preview .preview-card {
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
        }
        
        #preparing-pets-color-preview .preview-card-title {
            margin: 0 0 10px 0;
            font-size: 16px;
        }
        
        #preparing-pets-color-preview .preview-card-text {
            margin: 0 0 15px 0;
        }
        
        #preparing-pets-color-preview .preview-button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            margin-right: 10px;
            cursor: pointer;
            font-size: 14px;
        }
        
        #preparing-pets-color-preview .preview-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        #preparing-pets-color-preview .preview-buttons-section {
            margin-top: 20px;
        }
        
        #preparing-pets-color-preview .preview-buttons-grid {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        #preparing-pets-color-preview .preview-status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        #preparing-pets-color-preview .preview-status {
            padding: 10px 15px;
            border-radius: 4px;
            text-align: center;
            font-weight: 500;
        }
        
        #preparing-pets-color-preview .preview-typography-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        
        #preparing-pets-color-preview .typography-demo {
            padding: 15px;
            border-radius: 6px;
        }
        `;
        
        // Update the preview styles
        $('#preparing-pets-preview-styles').html(css);
    }
    
    /**
     * Initialize import/export functionality
     */
    function initializeImportExport() {
        // Export functionality
        $('#export-colors-btn').on('click', function() {
            const $button = $(this);
            const $status = $('#export-status');

            // Get current color data from the preview textarea
            const exportData = $('.export-preview-textarea').val();

            // Copy to clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(exportData).then(function() {
                    $status.html('<span style="color: #46b450;">✅ Copied to clipboard!</span>');
                    setTimeout(function() {
                        $status.html('');
                    }, 3000);
                }).catch(function(err) {
                    console.error('Failed to copy: ', err);
                    fallbackCopyToClipboard(exportData, $status);
                });
            } else {
                fallbackCopyToClipboard(exportData, $status);
            }
        });

        // Import form handling
        $('#import-colors-form').on('submit', function(e) {
            const $form = $(this);
            const $textarea = $('#import-colors-textarea');
            const $status = $('#import-status');
            const importData = $textarea.val().trim();

            // Clear previous status
            $status.html('');

            if (!importData) {
                e.preventDefault();
                $status.html('<span style="color: #dc3232;">❌ Please paste JSON data before importing.</span>');
                return false;
            }

            // Validate JSON
            try {
                JSON.parse(importData);
            } catch (err) {
                e.preventDefault();
                $status.html('<span style="color: #dc3232;">❌ Invalid JSON format: ' + err.message + '</span>');
                return false;
            }

            // Show confirmation dialog
            const confirmed = confirm(
                'Warning: This will overwrite your current color settings.\n\n' +
                'Are you sure you want to proceed?'
            );

            if (!confirmed) {
                e.preventDefault();
                return false;
            }

            // Show loading state
            $status.html('<span style="color: #0073aa;">⏳ Importing settings...</span>');
        });
    }

    /**
     * Fallback clipboard copy for older browsers
     */
    function fallbackCopyToClipboard(text, $status) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();

        try {
            const successful = document.execCommand('copy');
            if (successful) {
                $status.html('<span style="color: #46b450;">✅ Copied to clipboard!</span>');
            } else {
                $status.html('<span style="color: #dc3232;">❌ Failed to copy. Please manually copy the data.</span>');
            }
        } catch (err) {
            console.error('Fallback copy failed: ', err);
            $status.html('<span style="color: #dc3232;">❌ Copy not supported. Please manually copy the data.</span>');
        }

        document.body.removeChild(textArea);

        setTimeout(function() {
            $status.html('');
        }, 3000);
    }

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        // Only initialize if we're on the colors admin page
        if ($('.preparing-pets-color-picker').length > 0) {
            initializeCollapsibleSections();
            initializeColorPickers();
            initializeImportExport();

            // Do initial preview update to ensure styling is applied
            updatePreview();
        }
    });
    
})(jQuery);
