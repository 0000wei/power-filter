/**
 * Power Filter - Frontend JavaScript
 * 
 * Handles AJAX filtering and UI interactions
 */
(function($) {
    'use strict';
    
    // Main PowerFilter object
    window.PowerFilter = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initRangeSliders();
            this.initMobileFilters();
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;
            
            // Filter change (for auto mode)
            $(document).on('change', '.pf-filter-form input, .pf-filter-form select', function(e) {
                var $form = $(this).closest('.pf-filter-form');
                var $wrapper = $form.closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                
                if (self.getSubmissionMode(setId) === 'auto') {
                    self.submitFilters(setId);
                }
            });
            
            // Label buttons
            $(document).on('click', '.pf-label-btn', function(e) {
                e.preventDefault();
                $(this).toggleClass('pf-label-active');
                var value = $(this).data('value');
                var filter = $(this).data('filter');
                
                var $input = $('input[name="' + filter + '[]"][value="' + value + '"]');
                if ($input.length) {
                    $input.prop('checked', !$(this).hasClass('pf-label-active'));
                } else {
                    // Create hidden input for this value
                    var checked = $(this).hasClass('pf-label-active');
                    if (checked) {
                        $('<input>').attr({
                            type: 'hidden',
                            name: filter + '[]',
                            value: value
                        }).appendTo('.pf-filter-form');
                    } else {
                        $('input[name="' + filter + '[]"][value="' + value + '"]').remove();
                    }
                }
                
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                if (self.getSubmissionMode(setId) === 'auto') {
                    self.submitFilters(setId);
                }
            });
            
            // Color buttons
            $(document).on('click', '.pf-color-btn', function(e) {
                e.preventDefault();
                $(this).toggleClass('pf-color-active');
                var value = $(this).data('value');
                var filter = $(this).data('filter');
                
                var checked = $(this).hasClass('pf-color-active');
                var $input = $('input[name="' + filter + '[]"][value="' + value + '"]');
                
                if ($input.length) {
                    $input.prop('checked', checked);
                } else {
                    if (checked) {
                        $('<input>').attr({
                            type: 'hidden',
                            name: filter + '[]',
                            value: value
                        }).appendTo('.pf-filter-form');
                    } else {
                        $('input[name="' + filter + '[]"][value="' + value + '"]').remove();
                    }
                }
                
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                if (self.getSubmissionMode(setId) === 'auto') {
                    self.submitFilters(setId);
                }
            });
            
            // Rating buttons
            $(document).on('click', '.pf-rating-btn', function(e) {
                e.preventDefault();
                var $wrap = $(this).closest('.pf-rating-wrap');
                $wrap.find('.pf-rating-btn').removeClass('pf-rating-active');
                $(this).addClass('pf-rating-active');
                
                var value = $(this).data('value');
                var filter = $(this).data('filter');
                
                $('input[name="' + filter + '"]').val(value);
                
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                if (self.getSubmissionMode(setId) === 'auto') {
                    self.submitFilters(setId);
                }
            });
            
            // Clear button
            $(document).on('click', '.pf-clear-button', function(e) {
                e.preventDefault();
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                self.clearFilters(setId);
            });
            
            // Apply button
            $(document).on('click', '.pf-apply-button', function(e) {
                e.preventDefault();
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.data('set-id');
                self.submitFilters(setId);
            });
            
            // Chip remove
            $(document).on('click', '.pf-chip-remove', function(e) {
                e.preventDefault();
                var $chip = $(this).closest('.pf-chip');
                var filter = $chip.data('filter');
                var value = $chip.data('value');
                
                // Remove the filter value
                $('input[name="' + filter + '[]"][value="' + value + '"]').prop('checked', false);
                $('input[name="' + filter + '"][value="' + value + '"]').prop('checked', false);
                
                $chip.remove();
                
                // Trigger filter update
                var $wrapper = $(this).closest('.pf-filter-wrapper');
                var setId = $wrapper.length ? $wrapper.data('set-id') : $('.pf-filter-wrapper').data('set-id');
                if (setId && self.getSubmissionMode(setId) === 'auto') {
                    self.submitFilters(setId);
                }
            });
            
            // Sorting change
            $(document).on('change', '.pf-sorting-select', function(e) {
                e.preventDefault();
                var value = $(this).val();
                var $container = $(this).closest('.pf-sorting').data('set-id');
                
                // Parse sort value
                var parts = value.split('_');
                var orderby = parts[0];
                var order = parts[1] || 'desc';
                
                // Set hidden inputs
                $('input[name="orderby"]').val(orderby);
                $('input[name="order"]').val(order);
                
                if ($container) {
                    self.submitFilters($container);
                }
            });
            
            // Pagination
            $(document).on('click', '.pf-pagination button', function(e) {
                e.preventDefault();
                var page = $(this).data('page');
                var $container = $(this).closest('.pf-results-container');
                var setId = $container.data('set-id');
                
                if (setId) {
                    self.loadPage(setId, page);
                }
            });
            
            // Search
            $(document).on('keypress', '.pf-search-input', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    var $wrapper = $(this).closest('.pf-filter-wrapper');
                    var setId = $wrapper.data('set-id');
                    self.submitFilters(setId);
                }
            });
            
            // Mobile toggle
            $(document).on('click', '.pf-mobile-toggle', function(e) {
                e.preventDefault();
                self.openMobilePopup();
            });
            
            // Mobile close
            $(document).on('click', '.pf-mobile-close, .pf-mobile-popup-overlay', function(e) {
                e.preventDefault();
                self.closeMobilePopup();
            });
            
            // Mobile apply
            $(document).on('click', '.pf-mobile-apply', function(e) {
                e.preventDefault();
                var setId = $('#pf-mobile-popup').find('.pf-filter-wrapper').data('set-id');
                self.closeMobilePopup();
                self.submitFilters(setId);
            });
        },
        
        /**
         * Initialize range sliders
         */
        initRangeSliders: function() {
            $('.pf-range-slider').each(function() {
                var $slider = $(this);
                var min = parseFloat($slider.data('min'));
                var max = parseFloat($slider.data('max'));
                var step = parseFloat($slider.data('step')) || 1;
                var currentMin = parseFloat($slider.data('current-min')) || min;
                var currentMax = parseFloat($slider.data('current-max')) || max;
                var filter = $slider.data('filter');
                
                // Create range slider (requires jQuery UI or noUISlider)
                if ($.fn.slider) {
                    $slider.slider({
                        range: true,
                        min: min,
                        max: max,
                        step: step,
                        values: [currentMin, currentMax],
                        slide: function(event, ui) {
                            var $parent = $slider.closest('.pf-filter-content');
                            $parent.find('.pf-range-min').text(ui.values[0]);
                            $parent.find('.pf-range-max').text(ui.values[1]);
                            $parent.find('.pf-range-min-input').val(ui.values[0]);
                            $parent.find('.pf-range-max-input').val(ui.values[1]);
                        },
                        change: function(event, ui) {
                            var $wrapper = $slider.closest('.pf-filter-wrapper');
                            var setId = $wrapper.data('set-id');
                            if (PowerFilter.getSubmissionMode(setId) === 'auto') {
                                PowerFilter.submitFilters(setId);
                            }
                        }
                    });
                } else {
                    // Fallback to simple inputs
                    $slider.html('<input type="range" min="' + min + '" max="' + max + '" step="' + step + '" value="' + currentMin + '" class="pf-range-input-min"><input type="range" min="' + min + '" max="' + max + '" step="' + step + '" value="' + currentMax + '" class="pf-range-input-max">');
                }
            });
        },
        
        /**
         * Initialize mobile filters
         */
        initMobileFilters: function() {
            // Check if mobile
            if (window.innerWidth <= 768) {
                $('.pf-mobile-toggle').show();
            }
            
            // Resize handler
            $(window).on('resize', function() {
                if (window.innerWidth <= 768) {
                    $('.pf-mobile-toggle').show();
                } else {
                    $('.pf-mobile-toggle').hide();
                    PowerFilter.closeMobilePopup();
                }
            });
        },
        
        /**
         * Open mobile popup
         */
        openMobilePopup: function() {
            var $popup = $('#pf-mobile-popup');
            var $body = $popup.find('.pf-mobile-popup-body');
            
            // Clone filters to popup
            var $filters = $('.pf-filter-form').first().clone();
            $body.html($filters);
            
            $popup.show();
            $('body').addClass('pf-mobile-open');
        },
        
        /**
         * Close mobile popup
         */
        closeMobilePopup: function() {
            $('#pf-mobile-popup').hide();
            $('body').removeClass('pf-mobile-open');
        },
        
        /**
         * Get submission mode
         */
        getSubmissionMode: function(setId) {
            return $('.pf-filter-wrapper[data-set-id="' + setId + '"]').data('submission-mode') || 'auto';
        },
        
        /**
         * Submit filters via AJAX
         */
        submitFilters: function(setId) {
            var self = this;
            var $wrapper = $('.pf-filter-wrapper[data-set-id="' + setId + '"]');
            var $form = $wrapper.find('.pf-filter-form');
            var $resultsContainer = $('.pf-results-container[data-set-id="' + setId + '"]');
            
            if (!$resultsContainer.length) {
                // Fallback to form submit
                $form.submit();
                return;
            }
            
            // Show loading
            $resultsContainer.addClass('pf-loading');
            $resultsContainer.find('.pf-loading-overlay').show();
            
            // Collect filter data
            var filters = {};
            $form.find('input, select').each(function() {
                var name = $(this).attr('name');
                var value = $(this).val();
                
                if (name && value) {
                    if (name.indexOf('[]') > -1) {
                        name = name.replace('[]', '');
                        if (!filters[name]) {
                            filters[name] = [];
                        }
                        filters[name].push(value);
                    } else {
                        filters[name] = value;
                    }
                }
            });
            
            // Get sorting
            var orderby = filters.orderby || '';
            var order = filters.order || 'DESC';
            
            // AJAX request
            $.ajax({
                url: powerFilter.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'pf_filter',
                    nonce: powerFilter.nonce,
                    set_id: setId,
                    filters: filters,
                    orderby: orderby,
                    order: order,
                    page: 1
                },
                success: function(response) {
                    if (response.success) {
                        // Update results
                        $resultsContainer.find('.pf-results').html(response.data.html);
                        
                        // Update pagination
                        if (response.data.pagination) {
                            $resultsContainer.find('.pf-pagination').remove();
                            $resultsContainer.find('.pf-results').append(response.data.pagination);
                        }
                        
                        // Update result count
                        $resultsContainer.find('.pf-result-count').html(response.data.result_count);
                        
                        // Update chips
                        self.updateChips(setId, filters);
                        
                        // Update URL
                        self.updateURL(filters);
                        
                        // Trigger event
                        $(document).trigger('pf_filter_updated', [setId, response.data]);
                    }
                },
                error: function() {
                    console.error('Power Filter AJAX error');
                },
                complete: function() {
                    $resultsContainer.removeClass('pf-loading');
                    $resultsContainer.find('.pf-loading-overlay').hide();
                }
            });
        },
        
        /**
         * Load page via AJAX
         */
        loadPage: function(setId, page) {
            var $wrapper = $('.pf-filter-wrapper[data-set-id="' + setId + '"]');
            var $form = $wrapper.find('.pf-filter-form');
            var $resultsContainer = $('.pf-results-container[data-set-id="' + setId + '"]');
            
            // Collect filter data
            var filters = {};
            $form.find('input, select').each(function() {
                var name = $(this).attr('name');
                var value = $(this).val();
                
                if (name && value && $(this).is(':checked, :selected, [type="hidden"]')) {
                    if (name.indexOf('[]') > -1) {
                        name = name.replace('[]', '');
                        if (!filters[name]) {
                            filters[name] = [];
                        }
                        filters[name].push(value);
                    } else {
                        filters[name] = value;
                    }
                }
            });
            
            $resultsContainer.addClass('pf-loading');
            $resultsContainer.find('.pf-loading-overlay').show();
            
            $.ajax({
                url: powerFilter.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'pf_filter',
                    nonce: powerFilter.nonce,
                    set_id: setId,
                    filters: filters,
                    page: page
                },
                success: function(response) {
                    if (response.success) {
                        $resultsContainer.find('.pf-results').html(response.data.html);
                        
                        if (response.data.pagination) {
                            $resultsContainer.find('.pf-pagination').remove();
                            $resultsContainer.find('.pf-results').append(response.data.pagination);
                        }
                        
                        $resultsContainer.find('.pf-result-count').html(response.data.result_count);
                        
                        // Scroll to results
                        $('html, body').animate({
                            scrollTop: $resultsContainer.offset().top - 50
                        }, 300);
                    }
                },
                complete: function() {
                    $resultsContainer.removeClass('pf-loading');
                    $resultsContainer.find('.pf-loading-overlay').hide();
                }
            });
        },
        
        /**
         * Clear all filters
         */
        clearFilters: function(setId) {
            var $wrapper = $('.pf-filter-wrapper[data-set-id="' + setId + '"]');
            var $form = $wrapper.find('.pf-filter-form');
            
            // Reset form
            $form[0].reset();
            
            // Remove active states
            $form.find('.pf-label-active, .pf-color-active, .pf-rating-active').removeClass('pf-label-active pf-color-active pf-rating-active');
            
            // Clear range sliders
            $form.find('.pf-range-min-input, .pf-range-max-input').val('');
            
            // Submit cleared filters
            this.submitFilters(setId);
        },
        
        /**
         * Update chips display
         */
        updateChips: function(setId, filters) {
            var $chips = $('.pf-chips[data-set-id="' + setId + '"], .pf-filter-wrapper[data-set-id="' + setId + '"] .pf-chips');
            
            if (!$chips.length) return;
            
            var html = '';
            $.each(filters, function(key, values) {
                if (key === 'orderby' || key === 'order' || key === 'paged') return;
                
                if (!Array.isArray(values)) {
                    values = [values];
                }
                
                $.each(values, function(i, value) {
                    html += '<span class="pf-chip" data-filter="' + key + '" data-value="' + value + '">';
                    html += value;
                    html += '<button type="button" class="pf-chip-remove">&times;</button>';
                    html += '</span>';
                });
            });
            
            $chips.html(html);
        },
        
        /**
         * Update browser URL
         */
        updateURL: function(filters) {
            if (!window.history || !window.history.pushState) return;
            
            var url = window.location.pathname;
            var params = [];
            
            $.each(filters, function(key, values) {
                if (key === 'orderby' || key === 'order') {
                    params.push(key + '=' + encodeURIComponent(values));
                } else if (Array.isArray(values)) {
                    $.each(values, function(i, value) {
                        params.push(key + '[]=' + encodeURIComponent(value));
                    });
                } else {
                    params.push(key + '=' + encodeURIComponent(values));
                }
            });
            
            if (params.length) {
                url += '?' + params.join('&');
            }
            
            window.history.pushState({}, '', url);
        }
    };
    
    // Initialize on DOM ready
    $(document).ready(function() {
        PowerFilter.init();
    });
    
})(jQuery);
