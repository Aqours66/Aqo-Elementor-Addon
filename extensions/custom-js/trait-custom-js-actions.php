<?php
/**
 * Custom JS: admin actions
 *
 * Bulk/row actions, saving a script and the on/off + priority AJAX handlers.
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_Actions {

    /* ==================================================================
     * Admin: list actions (row links + bulk) — run before any output
     * ================================================================ */

    public function process_actions()
    {
        if (!current_user_can('manage_options')) return;

        // ---- Bulk actions (POST) ----
        if ('POST' === $_SERVER['REQUEST_METHOD'] && !empty($_POST['ids']) && is_array($_POST['ids'])) {
            $act = isset($_POST['action']) && '-1' !== $_POST['action'] ? sanitize_key(wp_unslash($_POST['action'])) : '';
            if ('' === $act && isset($_POST['action2']) && '-1' !== $_POST['action2']) {
                $act = sanitize_key(wp_unslash($_POST['action2']));
            }
            if ('' === $act) return;

            check_admin_referer('bulk-scripts');
            $ids = array_filter(array_map('absint', wp_unslash($_POST['ids'])));
            $msg = $this->run_action_on_ids($act, $ids);

            wp_safe_redirect($this->url(['msg' => $msg]));
            exit;
        }

        // ---- Single actions (GET) ----
        $act = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        $id  = isset($_GET['id']) ? absint($_GET['id']) : 0;

        if ($id && in_array($act, ['trash', 'restore', 'delete', 'clone', 'export', 'activate', 'deactivate'], true)) {
            check_admin_referer('imagint_js_' . $act . '_' . $id);

            if ('export' === $act) {
                $this->export_snippet($id);
                exit;
            }

            $msg = $this->run_action_on_ids($act, [$id]);
            wp_safe_redirect($this->url(['msg' => $msg]));
            exit;
        }
    }

    private function run_action_on_ids($act, array $ids)
    {
        $needs_unfiltered = in_array($act, ['activate', 'clone'], true);
        if ($needs_unfiltered && !current_user_can('unfiltered_html')) return 'noperm';

        $msg        = 'saved';
        $php_failed = false;

        foreach ($ids as $id) {
            $post = get_post($id);
            if (!$post || self::CPT !== $post->post_type) continue;

            switch ($act) {
                case 'activate':
                    if ('publish' === $post->post_status) {
                        // A PHP snippet with a syntax error is never switched on.
                        $s = self::get_snippet($id);
                        if ($s && 'php' === $s['type'] && '' !== self::check_php_syntax($s['code'])) {
                            $php_failed = true;
                            break;
                        }
                        update_post_meta($id, '_imagint_js_enabled', 'yes');
                        update_post_meta($id, '_imagint_js_error', '');
                    }
                    $msg = 'activated';
                    break;
                case 'deactivate':
                    update_post_meta($id, '_imagint_js_enabled', '');
                    $msg = 'deactivated';
                    break;
                case 'trash':
                    update_post_meta($id, '_imagint_js_enabled', '');
                    wp_trash_post($id);
                    $msg = 'trashed';
                    break;
                case 'restore':
                    wp_untrash_post($id);
                    $msg = 'restored';
                    break;
                case 'delete':
                    wp_delete_post($id, true);
                    $msg = 'deleted';
                    break;
                case 'clone':
                    $s = self::get_snippet($id);
                    if ($s) {
                        $s['title']   = sprintf(/* translators: %s: script name */ __('%s (copy)', 'elementor-addon'), $s['title']);
                        $s['enabled'] = '';
                        $msg = self::save_snippet(0, $s) ? 'cloned' : ('php' === $s['type'] && self::is_php_locked() ? 'php_locked' : 'saved');
                    }
                    break;
            }
        }

        self::flush_active_cache();
        return $php_failed ? 'php_activate_fail' : $msg;
    }

    public function handle_save()
    {
        if (!self::can_edit()) {
            wp_die(esc_html__('You do not have permission to do this.', 'elementor-addon'));
        }
        check_admin_referer('imagint_js_save');

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if ($id) {
            $existing = get_post($id);
            if (!$existing || self::CPT !== $existing->post_type) $id = 0;
        }

        $data = [
            'title'       => isset($_POST['title']) ? (string) wp_unslash($_POST['title']) : '',
            'description' => isset($_POST['description']) ? (string) wp_unslash($_POST['description']) : '',
            'tags'        => isset($_POST['tags']) ? (string) wp_unslash($_POST['tags']) : '',
            'code'        => isset($_POST['code']) ? (string) wp_unslash($_POST['code']) : '',
            'type'        => (isset($_POST['type']) && 'php' === $_POST['type']) ? 'php' : 'js',
            'location'    => (isset($_POST['location']) && 'header' === $_POST['location']) ? 'header' : 'footer',
            'php_scope'   => (isset($_POST['php_scope']) && in_array(sanitize_key(wp_unslash($_POST['php_scope'])), ['frontend', 'admin'], true)) ? sanitize_key(wp_unslash($_POST['php_scope'])) : 'everywhere',
            'scope'       => (isset($_POST['scope']) && 'pages' === $_POST['scope']) ? 'pages' : 'all',
            'pages'       => isset($_POST['pages']) ? (string) wp_unslash($_POST['pages']) : '',
            'editor'      => (isset($_POST['editor']) && 'yes' === $_POST['editor']) ? 'yes' : '',
            'priority'    => isset($_POST['priority']) ? (int) $_POST['priority'] : 10,
            'enabled'     => (isset($_POST['enabled']) && 'yes' === $_POST['enabled']) ? 'yes' : '',
        ];

        if (self::is_php_locked() && ('php' === $data['type'] || ($id && 'php' === get_post_meta($id, '_imagint_js_type', true)))) {
            wp_safe_redirect($this->url(['msg' => 'php_locked']));
            exit;
        }

        $saved = self::save_snippet($id, $data);
        self::flush_active_cache();

        $msg = 'saved';
        if ($saved) {
            $s = self::get_snippet($saved);
            if ($s && '' !== $s['error']) $msg = 'php_syntax'; // saved, but left inactive
        }

        wp_safe_redirect($this->url($saved ? ['action' => 'edit', 'id' => $saved, 'msg' => $msg] : ['action' => 'new']));
        exit;
    }

    /* ==================================================================
     * Admin: AJAX (toggle + priority)
     * ================================================================ */

    public function ajax_toggle()
    {
        check_ajax_referer(self::AJAX_NONCE, 'nonce');
        if (!self::can_edit()) wp_send_json_error(['message' => 'permission'], 403);

        $id    = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $state = !empty($_POST['state']) ? 'yes' : '';
        $post  = get_post($id);

        if (!$post || self::CPT !== $post->post_type || 'publish' !== $post->post_status) {
            wp_send_json_error(['message' => 'not found'], 404);
        }

        if ('yes' === $state) {
            // A PHP snippet with a syntax error is never switched on.
            $s = self::get_snippet($post);
            if ($s && 'php' === $s['type'] && '' !== self::check_php_syntax($s['code'])) {
                wp_send_json_error(['message' => 'php_syntax']);
            }
            update_post_meta($id, '_imagint_js_error', '');
        }

        update_post_meta($id, '_imagint_js_enabled', $state);
        self::flush_active_cache();
        wp_send_json_success(['id' => $id, 'enabled' => $state]);
    }

    public function ajax_priority()
    {
        check_ajax_referer(self::AJAX_NONCE, 'nonce');
        if (!self::can_edit()) wp_send_json_error(['message' => 'permission'], 403);

        $id   = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $post = get_post($id);

        if (!$post || self::CPT !== $post->post_type) {
            wp_send_json_error(['message' => 'not found'], 404);
        }

        $prio = isset($_POST['priority']) ? max(-9999, min(9999, (int) $_POST['priority'])) : 10;
        update_post_meta($id, '_imagint_js_priority', $prio);
        self::flush_active_cache();
        wp_send_json_success(['id' => $id, 'priority' => $prio]);
    }
}
