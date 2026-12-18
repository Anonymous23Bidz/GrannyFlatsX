<?php

/**
 * Child Theme Functions
 *
 * @package Hello_Elementor_Child
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Theme setup
 */
require_once get_stylesheet_directory() . '/inc/setup/theme-setup.php';

/**
 * Enqueue styles and scripts
 */
require_once get_stylesheet_directory() . '/inc/setup/enqueue.php';
require_once get_stylesheet_directory() . '/inc/setup/theme-setup.php';

/**
 * Hooks
 */
require_once get_stylesheet_directory() . '/inc/hooks/frontend.php';
require_once get_stylesheet_directory() . '/inc/hooks/admin.php';
require_once get_stylesheet_directory() . '/inc/hooks/filters.php';

/**
 * Helpers
 */
require_once get_stylesheet_directory() . '/inc/helpers/general.php';

/**
 * ACF
 */
require_once get_stylesheet_directory() . '/inc/acf/fields.php';

/**
 * Elementor integrations
 */
require_once get_stylesheet_directory() . '/inc/integrations/elementor.php';
require_once get_stylesheet_directory() . '/inc/integrations/odoo-events.php';
require_once get_stylesheet_directory() . '/inc/integrations/event-taxonomy-permalinks.php';
require_once get_stylesheet_directory() . '/inc/integrations/dynamic-navigation.php';

/**
 * AJAX
 */
require_once get_stylesheet_directory() . '/inc/ajax/ajax.php';

/**
 * Shortcodes
 */
require_once get_stylesheet_directory() . '/inc/shortcodes/post-title.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/single-locations.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/accordion.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/breadcrumbs.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/property-check.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/suburb-filter.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/floorplan-filter.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/bedrooms-ajax-filter.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/get-quote-form.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/custom-nav.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/project-gallery-slider.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/guest-registration-form.php';
require_once get_stylesheet_directory() . '/inc/shortcodes/testimonials.php';
