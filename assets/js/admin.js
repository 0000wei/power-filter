/**
 * Power Filter - Admin JavaScript
 * 
 * Admin UI interactions
 */
(function($) {
    'use strict';
    
    // Admin object
    var PFAdmin = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initSortable();
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;
            
            // Add filter
            $('#pf-add-filter').on('click', function(e) {
                e.preventDefault();
                self.addFilter();
            });
            
            // Remove filter
            $(document).on('click', '.pf-filter-remove', function(e) {
                e.preventDefault();
                $(this).closest('.pf-filter-item').slideUp(200, function() {
                    $(this).remove();
                });
            });
            
            // Toggle filter
            $(document).on('click', '.pf-filter-toggle', function(e) {
                e.preventDefault();
                var $item = $(this).closest('.pf-filter-item');
                var $body = $item.find('.pf-filter-body');
                var $icon = $(this).find('.dashicons');
                
                $body.slideToggle(200);
                $icon.toggleClass('dashicons-arrow-down dashicons-arrow-up');
            });
            
            // Filter type change
            $(document).on('change', '.pf-filter-type', function() {
                var type = $(this).val();
                var $item = $(this).closest('.pf-filter-item');
                
                // Show/hide appropriate source fields
                if (type === 'taxonomy') {
                    $item.find('.pf-taxonomy-source').show();
                    $item.find('.pf-meta-source').hide();
                } else if (type === 'meta') {
                    $item.find('.pf-taxonomy-source').hide();
                    $item.find('.pf-meta-source').show();
                } else {
                    $item.find('.pf-taxonomy-source').hide();
                    $item.find('.pf-meta-source').hide();
                }
            });
            
            // View type change
            $(document).on('change', '.pf-filter-item select[name$="[view_type]"]', function() {
                var type = $(this).val();
                var $item = $(this).closest('.pf-filter-item');
                
                if (type === 'range_slider' || type === 'range_input') {
                    $item.find('.pf-range-options').show();
                } else {
                    $item.find('.pf-range-options').hide();
                }
            });
            
            // Filter label change
            $(document).on('input', '.pf-filter-label-input', function() {
                var $item = $(this).closest('.pf-filter-item');
                $item.find('.pf-filter-title').text($(this).val() || 'New Filter');
            });
            
            // Post type change
            $('#pf_post_type').on('change', function() {
                var postType = $(this).val();
                self.loadTaxonomies(postType);
            });
            
            // Copy shortcode
            $(document).on('click', '.pf-copy-shortcode', function(e) {
                e.preventDefault();
                var shortcode = $(this).data('shortcode');
                self.copyToClipboard(shortcode);
                $(this).addClass('pf-copied').find('.dashicons').removeClass('dashicons-admin-page').addClass('dashicons-yes');
                setTimeout(function() {
                    $('.pf-copy-shortcode').removeClass('pf-copied').find('.dashicons').removeClass('dashicons-yes').addClass('dashicons-admin-page');
                }, 2000);
            });
        },
        
        /**
         * Initialize sortable
         */
        initSortable: function() {
            $('#pf-filters-list').sortable({
                handle: '.pf-filter-drag-handle',
                placeholder: 'pf-filter-placeholder',
                axis: 'y',
                opacity: 0.7,
                tolerance: 'pointer',
                update: function(event, ui) {
                    // Reindex filters after sorting
                    PFAdmin.reindexFilters();
                }
            });
        },
        
        /**
         * Add new filter
         */
        addFilter: function() {
            var index = this.getNextIndex();
            var template = $('#pf-filter-template').html();
            
            template = template.replace(/\{\{INDEX\}\}/g, index);
            
            var $item = $(template);
            $item.hide();
            
            // Generate unique ID
            var uniqueId = 'pf_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            $item.find('input[name$="[id]"]').val(uniqueId);
            
            $('#pf-filters-list').append($item);
            $item.slideDown(200);
            
            // Scroll to new filter
            $('html, body').animate({
                scrollTop: $item.offset().top - 100
            }, 300);
        },
        
        /**
         * Get next filter index
         */
        getNextIndex: function() {
            var maxIndex = 0;
            $('.pf-filter-item').each(function() {
                var index = parseInt($(this).data('index')) || 0;
                if (index > maxIndex) {
                    maxIndex = index;
                }
            });
            return maxIndex + 1;
        },
        
        /**
         * Reindex filters after sorting
         */
        reindexFilters: function() {
            $('.pf-filter-item').each(function(index) {
                $(this).attr('data-index', index);
                
                // Update all input names
                $(this).find('input, select').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        name = name.replace(/\[pf_filters\]\[\d+\]/, '[pf_filters][' + index + ']');
                        $(this).attr('name', name);
                    }
                });
            });
        },
        
        /**
         * Load taxonomies for post type
         */
        loadTaxonomies: function(postType) {
            $.ajax({
                url: powerFilterAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'pf_get_taxonomies',
                    nonce: powerFilterAdmin.nonce,
                    post_type: postType
                },
                success: function(response) {
                    if (response.success) {
                        var $selects = $('.pf-taxonomy-select');
                        $selects.each(function() {
                            var currentValue = $(this).val();
                            $(this).empty();
                            
                            $.each(response.data.taxonomies, function(value, label) {
                                $(this).append('<option value="' + value + '">' + label + '</option>');
                            }.bind(this));
                            
                            if (currentValue) {
                                $(this).val(currentValue);
                            }
                        });
                    }
                }
            });
        },
        
        /**
         * Copy to clipboard
         */
        copyToClipboard: function(text) {
            var $temp = $('<input>');
            $('body').append($temp);
            $temp.val(text).select();
            document.execCommand('copy');
            $temp.remove();
        }
    };
    
    // Initialize
    $(document).ready(function() {
        PFAdmin.init();
    });
    
})(jQuery);
