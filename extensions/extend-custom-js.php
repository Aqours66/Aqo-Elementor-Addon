<?php
if (!defined('ABSPATH')) exit;

require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-data.php';
require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-admin.php';
require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-actions.php';
require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-transfer.php';
require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-frontend.php';
require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/trait-custom-js-php.php';

/**
 * Imagint Custom JS Manager
 *
 * Site-wide JavaScript scripts and PHP snippets (not per widget). Every script has its own
 * on/off switch and priority. JavaScript also has a load location (header/footer) and page
 * targeting; PHP snippets run on the server (everywhere, front end only or admin only).
 *
 * Admin: Imagint Addons -> Custom JS
 * Scripts are stored as a private custom post type (imagint_js).
 * Nothing is printed inside the Elementor editor preview unless a script
 * explicitly allows it, so a broken script can never lock you out of the editor.
 */
class Imagint_Extend_Custom_JS
{
    use Imagint_Custom_JS_Data,
        Imagint_Custom_JS_Admin,
        Imagint_Custom_JS_Actions,
        Imagint_Custom_JS_Transfer,
        Imagint_Custom_JS_Frontend,
        Imagint_Custom_JS_PHP;

    const CPT        = 'imagint_js';
    const PAGE_SLUG  = 'elementor-addon-custom-js';
    const LEGACY_OPT = 'elementor_addon_custom_js';
    const MIGRATED   = 'elementor_addon_custom_js_migrated';
    const AJAX_NONCE = 'imagint_js_ajax';
    const ACTIVE_OPT = 'elementor_addon_custom_js_active'; // saved copy of the active scripts
    const CACHE_VER  = 2;                                   // bump if the snippet array shape changes

    private $page_hook = '';
    private static $active_cache = null;

    public function __construct()
    {
        add_action('init', [$this, 'register_cpt'], 20);
        add_action('init', [$this, 'maybe_migrate'], 30);
        add_filter('wp_untrash_post_status', [$this, 'untrash_status'], 10, 3);

        // Keep the saved copy of active scripts fresh (any change to a script or its settings clears it).
        add_action('added_post_meta', [$this, 'maybe_flush_on_meta'], 10, 3);
        add_action('updated_post_meta', [$this, 'maybe_flush_on_meta'], 10, 3);
        add_action('deleted_post_meta', [$this, 'maybe_flush_on_meta'], 10, 3);
        add_action('transition_post_status', [$this, 'maybe_flush_on_status'], 10, 3);
        add_action('before_delete_post', [$this, 'maybe_flush_on_delete']);

        // Admin
        add_action('admin_menu', [$this, 'register_menu'], 20);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin']);
        add_action('admin_post_imagint_js_save', [$this, 'handle_save']);
        add_action('admin_post_imagint_js_import', [$this, 'handle_import']);
        add_action('wp_ajax_imagint_js_toggle', [$this, 'ajax_toggle']);
        add_action('wp_ajax_imagint_js_priority', [$this, 'ajax_priority']);

        // PHP snippets run early on init (priority 1) so they can add their own init hooks, shortcodes and filters
        add_action('init', [$this, 'run_php_snippets'], 1);

        // Frontend
        add_action('wp_head', [$this, 'print_header'], 99);
        add_action('wp_footer', [$this, 'print_footer'], 99);
    }
}

new Imagint_Extend_Custom_JS();
