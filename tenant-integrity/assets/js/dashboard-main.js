/**
 * Tenant Integrity Systems™ - Dashboard JavaScript
 * File: tenant-integrity/assets/js/dashboard-main.js
 */

(function($) {
    'use strict';
    
    // Global modal functions
    window.tiOpenModal = function(modalId) {
        $('#' + modalId).addClass('active');
    };
    
    window.tiCloseModal = function(modalId) {
        $('#' + modalId).removeClass('active');
    };
    
    // Close modal on outside click
    $(document).on('click', '.ti-modal', function(e) {
        if ($(e.target).hasClass('ti-modal')) {
            $(this).removeClass('active');
        }
    });
    
    // Close modal on ESC key
    $(document).keyup(function(e) {
        if (e.key === "Escape") {
            $('.ti-modal').removeClass('active');
        }
    });
    
    // Mobile sidebar toggle
    $('.ti-mobile-menu-btn').on('click', function() {
        $('.ti-sidebar').toggleClass('mobile-open');
    });
    
    // Form validation helper
    window.tiValidateForm = function(formId) {
        const form = document.getElementById(formId);
        if (!form) return false;
        
        const inputs = form.querySelectorAll('[required]');
        let isValid = true;
        
        inputs.forEach(function(input) {
            if (!input.value.trim()) {
                input.classList.add('error');
                isValid = false;
            } else {
                input.classList.remove('error');
            }
        });
        
        return isValid;
    };
    
    // Show loading spinner
    window.tiShowLoading = function(buttonId, loadingText = 'Processing...') {
        const $btn = $('#' + buttonId);
        $btn.data('original-text', $btn.html());
        $btn.prop('disabled', true).html(loadingText + ' <span class="ti-spinner"></span>');
    };
    
    // Hide loading spinner
    window.tiHideLoading = function(buttonId) {
        const $btn = $('#' + buttonId);
        const originalText = $btn.data('original-text');
        $btn.prop('disabled', false).html(originalText);
    };
    
    // Show notification
    window.tiShowNotification = function(message, type = 'success') {
        const alertClass = 'ti-alert-' + type;
        const notification = $('<div class="ti-alert ' + alertClass + '" style="position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 400px; animation: slideInRight 0.3s ease;">' + message + '</div>');
        
        $('body').append(notification);
        
      
    };
    
    // AJAX error handler
    $(document).ajaxError(function(event, jqxhr, settings, thrownError) {
        console.error('AJAX Error:', thrownError);
        tiShowNotification('An error occurred. Please try again.', 'error');
    });
    
    // Confirm delete actions
    $(document).on('click', '[data-confirm]', function(e) {
        const message = $(this).data('confirm');
        if (!confirm(message)) {
            e.preventDefault();
            return false;
        }
    });
    
    // Copy to clipboard functionality
    window.tiCopyToClipboard = function(text) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        
        try {
            document.execCommand('copy');
            tiShowNotification('Copied to clipboard!', 'success');
        } catch (err) {
            tiShowNotification('Failed to copy', 'error');
        }
        
        document.body.removeChild(textarea);
    };
    
    // Auto-hide alerts after 5 seconds
    // setTimeout(function() {
    //     $('.ti-alert').not('.ti-alert-permanent').fadeOut();
    // }, 5000);
    
    // Smooth scroll to anchors
    $('a[href^="#"]').on('click', function(e) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    });
    
    // Form input formatting
    $('input[type="tel"]').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        if (value.length > 0) {
            if (value.length <= 3) {
                value = value;
            } else if (value.length <= 6) {
                value = '(' + value.slice(0, 3) + ') ' + value.slice(3);
            } else {
                value = '(' + value.slice(0, 3) + ') ' + value.slice(3, 6) + '-' + value.slice(6, 10);
            }
            $(this).val(value);
        }
    });
    
    // ZIP code formatting
    $('input[name="zip_code"]').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        if (value.length > 5) {
            value = value.slice(0, 5) + '-' + value.slice(5, 9);
        }
        $(this).val(value);
    });
    
    // Tooltips (if needed)
    $('[data-tooltip]').hover(
        function() {
            const text = $(this).data('tooltip');
            const tooltip = $('<div class="ti-tooltip">' + text + '</div>');
            $('body').append(tooltip);
            
            const pos = $(this).offset();
            tooltip.css({
                top: pos.top - tooltip.outerHeight() - 10,
                left: pos.left + ($(this).outerWidth() / 2) - (tooltip.outerWidth() / 2)
            });
        },
        function() {
            $('.ti-tooltip').remove();
        }
    );
    
    // Table row click to expand
    $('.ti-table-expandable tr').on('click', function() {
        $(this).toggleClass('expanded');
        $(this).find('.ti-table-details').slideToggle();
    });
    
    // Auto-save draft (for longer forms)
    let autoSaveTimer;
    $('.ti-form-autosave input, .ti-form-autosave textarea, .ti-form-autosave select').on('change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            tiShowNotification('Draft saved', 'info');
            // Implement actual save logic here
        }, 2000);
    });
    
    // Initialize on document ready
    $(document).ready(function() {
        // Add fade-in animation to cards
        $('.ti-content-card, .ti-stat-card').css('opacity', 0).each(function(index) {
            $(this).delay(index * 100).animate({opacity: 1}, 300);
        });
        
        // Add active class to current menu item
        const currentPage = new URLSearchParams(window.location.search).get('ti_page');
        if (currentPage) {
            $('.ti-sidebar-menu a').each(function() {
                const href = $(this).attr('href');
                if (href && href.includes('ti_page=' + currentPage)) {
                    $(this).addClass('active');
                }
            });
        }
    });
    
})(jQuery);

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .ti-tooltip {
        position: absolute;
        background: #1E3A5F;
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 13px;
        z-index: 10000;
        pointer-events: none;
        white-space: nowrap;
    }
    
    .ti-tooltip:after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        margin-left: -5px;
        border: 5px solid transparent;
        border-top-color: #1E3A5F;
    }
`;
document.head.appendChild(style);