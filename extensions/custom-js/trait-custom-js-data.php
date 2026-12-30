<?php
/**
 * Custom JS: data layer
 *
 * Post type, defaults, reading/saving a script, legacy migration and the saved copy of the active scripts (cache).
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_Data {

    /* ==================================================================
     * Data layer
     * ================================================================ */

    public function register_cpt()
    {
        register_post_type(self::CPT, [
            'labels'              => ['name' => __('Custom JS', 'elementor-addon')],
            'public'              => false,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'rewrite'             => false,
            'query_var'           => false,
            'supports'            => ['title', 'excerpt'],
        ]);
    }

    public function untrash_status($new_status, $post_id, $previous_status)
    {
        return (self::CPT === get_post_type($post_id)) ? 'publish' : $new_status;
    }

    public static function defaults()
    {
        return [
            'title'       => '',
            'description' => '',
            'tags'        => '',
            'code'        => '',
            'enabled'     => '',
            'type'        => 'js',         // js | php
            'location'    => 'footer',     // footer | header (js only)
            'php_scope'   => 'everywhere', // everywhere | frontend | admin (php only)
            'scope'       => 'all',    // all | pages
            'pages'       => '',
            'editor'      => '',
            'priority'    => 10,
        ];
    }

    public static function get_snippet($post)
    {
        $post = get_post($post);
        if (!$post || self::CPT !== $post->post_type) return null;

        $d = self::defaults();
        foreach (['code', 'enabled', 'type', 'location', 'php_scope', 'scope', 'pages', 'editor', 'tags'] as $k) {
            $v = get_post_meta($post->ID, '_imagint_js_' . $k, true);
            if ('' !== $v && false !== $v) $d[$k] = $v;
        }
        $prio = get_post_meta($post->ID, '_imagint_js_priority', true);
        if ('' !== $prio && false !== $prio) $d['priority'] = (int) $prio;

        $d['type']      = ('php' === $d['type']) ? 'php' : 'js';
        $d['php_scope'] = in_array($d['php_scope'], ['everywhere', 'frontend', 'admin'], true) ? $d['php_scope'] : 'everywhere';
        $d['error']     = (string) get_post_meta($post->ID, '_imagint_js_error', true); // set when a PHP snippet was switched off by an error

        $d['id']          = (int) $post->ID;
        $d['title']       = $post->post_title;
        $d['description'] = $post->post_excerpt;
        $d['status']      = $post->post_status;
        $d['modified']    = $post->post_modified_gmt;

        return $d;
    }

    /**
     * Create (id = 0) or update a script. $data is expected UNslashed.
     */
    public static function save_snippet($id, array $data)
    {
        $d = wp_parse_args($data, self::defaults());

        // Every way of writing a snippet (editor, clone, import) ends up here.
        if (self::is_php_locked() && ('php' === $d['type'] || ($id && 'php' === get_post_meta($id, '_imagint_js_type', true)))) return 0;

        $title = trim(wp_strip_all_tags((string) $d['title']));
        if ('' === $title) $title = __('Untitled script', 'elementor-addon');

        $args = [
            'post_type'    => self::CPT,
            'post_title'   => $title,
            'post_excerpt' => sanitize_textarea_field((string) $d['description']),
            'post_status'  => 'publish',
        ];

        if ($id) {
            $args['ID'] = (int) $id;
            $result = wp_update_post(wp_slash($args), true);
        } else {
            $result = wp_insert_post(wp_slash($args), true);
        }
        if (is_wp_error($result) || !$result) return 0;
        $id = (int) $result;

        $type = ('php' === $d['type']) ? 'php' : 'js';
        $code = (string) $d['code'];

        if ('php' === $type) {
            // Drop an accidental opening/closing PHP tag.
            $code = self::clean_php($code);
        } else {
            // People type plain JS; drop an accidental <script> wrapper.
            $code = preg_replace('#^\s*<script[^>]*>#i', '', $code);
            $code = preg_replace('#</script>\s*$#i', '', $code);
        }

        // A PHP snippet with a syntax error is saved, but never switched on.
        $error   = ('php' === $type) ? self::check_php_syntax($code) : '';
        $enabled = ('yes' === $d['enabled'] && '' === $error) ? 'yes' : '';

        update_post_meta($id, '_imagint_js_code', wp_slash($code)); // slashed: update_post_meta unslashes
        update_post_meta($id, '_imagint_js_type', $type);
        update_post_meta($id, '_imagint_js_error', $error);
        update_post_meta($id, '_imagint_js_enabled', $enabled);
        update_post_meta($id, '_imagint_js_php_scope', in_array($d['php_scope'], ['everywhere', 'frontend', 'admin'], true) ? $d['php_scope'] : 'everywhere');
        update_post_meta($id, '_imagint_js_location', 'header' === $d['location'] ? 'header' : 'footer');
        update_post_meta($id, '_imagint_js_scope', 'pages' === $d['scope'] ? 'pages' : 'all');
        update_post_meta($id, '_imagint_js_pages', sanitize_textarea_field((string) $d['pages']));
        update_post_meta($id, '_imagint_js_editor', 'yes' === $d['editor'] ? 'yes' : '');
        update_post_meta($id, '_imagint_js_priority', max(-9999, min(9999, (int) $d['priority'])));
        update_post_meta($id, '_imagint_js_tags', sanitize_text_field((string) $d['tags']));

        return $id;
    }

    public function maybe_migrate()
    {
        if (get_option(self::MIGRATED)) return;
        update_option(self::MIGRATED, '1', false);

        $old = get_option(self::LEGACY_OPT);
        if (!is_array($old) || '' === trim((string) ($old['code'] ?? ''))) return;

        self::save_snippet(0, [
            'title'    => __('Imported custom script', 'elementor-addon'),
            'code'     => (string) $old['code'],
            'enabled'  => ('yes' === ($old['enabled'] ?? '')) ? 'yes' : '',
            'location' => $old['location'] ?? 'footer',
            'scope'    => $old['scope'] ?? 'all',
            'pages'    => $old['pages'] ?? '',
            'editor'   => $old['run_in_editor'] ?? '',
            'priority' => 10,
        ]);
    }

    /* ==================================================================
     * Frontend output
     * ================================================================ */

    /**
     * Drop the in-request and the saved copy of the active scripts.
     */
    public static function flush_active_cache()
    {
        self::$active_cache = null;
        delete_option(self::ACTIVE_OPT);
    }

    public function maybe_flush_on_meta($meta_id, $post_id, $meta_key)
    {
        if (0 === strpos((string) $meta_key, '_imagint_js_')) self::flush_active_cache();
    }

    public function maybe_flush_on_status($new_status, $old_status, $post)
    {
        if ($post && self::CPT === $post->post_type) self::flush_active_cache();
    }

    public function maybe_flush_on_delete($post_id)
    {
        if (self::CPT === get_post_type($post_id)) self::flush_active_cache();
    }

    /**
     * Active scripts, sorted. The result is saved in one option (loaded with
     * WordPress's normal autoloaded options), so a normal page view runs NO
     * extra database query. It is rebuilt only after a script changes.
     */
    private static function get_active_snippets()
    {
        if (null !== self::$active_cache) return self::$active_cache;

        $saved = get_option(self::ACTIVE_OPT, null);
        if (is_array($saved) && isset($saved['v'], $saved['list']) && self::CACHE_VER === $saved['v'] && is_array($saved['list'])) {
            self::$active_cache = $saved['list'];
            return self::$active_cache;
        }

        $posts = get_posts([
            'post_type'        => self::CPT,
            'post_status'      => 'publish',
            'numberposts'      => 200,
            'meta_key'         => '_imagint_js_enabled',
            'meta_value'       => 'yes',
            'no_found_rows'    => true,
            'suppress_filters' => true,
        ]);

        $list = [];
        foreach ($posts as $p) {
            $s = self::get_snippet($p);
            if ($s && '' !== trim((string) $s['code'])) $list[] = $s;
        }

        usort($list, function ($a, $b) {
            return ($a['priority'] <=> $b['priority']) ?: ($a['id'] <=> $b['id']);
        });

        // Small copies are autoloaded (zero extra queries). A very large copy is
        // stored without autoload so it can't slow down unrelated requests.
        $payload  = ['v' => self::CACHE_VER, 'list' => $list];
        $autoload = strlen(maybe_serialize($payload)) < 150000;
        update_option(self::ACTIVE_OPT, $payload, $autoload);

        self::$active_cache = $list;
        return $list;
    }
}
