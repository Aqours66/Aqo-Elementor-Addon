<?php
/**
 * Custom JS: front-end output
 *
 * Prints the active scripts in the header/footer, page targeting and the Elementor-editor guard.
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_Frontend {

    public function print_header()
    {
        $this->print_scripts('header');
    }

    public function print_footer()
    {
        $this->print_scripts('footer');
    }

    private function print_scripts($where)
    {
        if (is_admin() || is_feed()) return;

        // Emergency kill switch: add define('IMAGINT_DISABLE_CUSTOM_JS', true); to
        // wp-config.php to stop every saved script from printing (e.g. after a hack).
        if (defined('IMAGINT_DISABLE_CUSTOM_JS') && IMAGINT_DISABLE_CUSTOM_JS) return;

        $in_editor = null; // evaluated lazily

        foreach (self::get_active_snippets() as $s) {
            if ('php' === ($s['type'] ?? 'js')) continue; // PHP snippets run on the server, they are never printed
            if ($where !== $s['location']) continue;

            if ('pages' === $s['scope'] && !$this->matches_current_page($s['pages'])) continue;

            if ('yes' !== $s['editor']) {
                if (null === $in_editor) $in_editor = $this->is_elementor_editor();
                if ($in_editor) continue;
            }

            echo "\n<script id=\"imagint-custom-js-" . (int) $s['id'] . "\">\n" . $s['code'] . "\n</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-authored JS (requires unfiltered_html)
        }
    }

    /**
     * Does the current request match the configured list?
     * Items: ID (42), slug (about-us), "home", or path (/products/ , /products/*).
     */
    private function matches_current_page($list)
    {
        $items = preg_split('/[\s,]+/', strtolower(trim((string) $list)), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($items)) return false;

        $queried_id = (int) get_queried_object_id();
        $queried    = get_queried_object();
        $slug       = ($queried instanceof \WP_Post) ? strtolower($queried->post_name) : '';

        $request_path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $home_path    = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
        if ('' !== $home_path && 0 === strpos($request_path, $home_path)) {
            $request_path = substr($request_path, strlen($home_path));
        }
        $request_path = strtolower(trim($request_path, '/'));

        // WooCommerce shop page is an archive, so check its page ID too
        $shop_id = (function_exists('is_shop') && function_exists('wc_get_page_id') && is_shop()) ? (int) wc_get_page_id('shop') : 0;

        foreach ($items as $item) {
            if ('home' === $item || 'front' === $item) {
                if (is_front_page()) return true;
                continue;
            }

            if (ctype_digit($item)) {
                $id = (int) $item;
                if ($id > 0 && ($id === $queried_id || $id === $shop_id)) return true;
                continue;
            }

            if (false !== strpos($item, '/')) {
                $wildcard = ('*' === substr($item, -1));
                $path     = strtolower(trim(rtrim($item, '*'), '/'));
                if ($wildcard) {
                    if ('' === $path || $request_path === $path || 0 === strpos($request_path, $path . '/')) return true;
                } elseif ($request_path === $path) {
                    return true;
                }
                continue;
            }

            if ('' !== $slug && $slug === $item) return true;
        }

        return false;
    }

    private function is_elementor_editor()
    {
        // The editor preview iframe always carries ?elementor-preview=<id>
        if (!empty($_GET['elementor-preview']) && current_user_can('edit_posts')) return true; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if (!class_exists('\Elementor\Plugin')) return false;

        $plugin = \Elementor\Plugin::$instance;

        if (isset($plugin->preview) && $plugin->preview->is_preview_mode()) return true;
        if (isset($plugin->editor) && $plugin->editor->is_edit_mode()) return true;

        return false;
    }
}
