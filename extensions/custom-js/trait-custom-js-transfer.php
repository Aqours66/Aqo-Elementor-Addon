<?php
/**
 * Custom JS: import / export
 *
 * JSON export of one or several scripts and the import handler.
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_Transfer {

    /* ==================================================================
     * Export / Import
     * ================================================================ */

    private function export_row($s)
    {
        return [
            'title'       => $s['title'],
            'description' => $s['description'],
            'tags'        => $s['tags'],
            'code'        => $s['code'],
            'type'        => $s['type'],
            'location'    => $s['location'],
            'php_scope'   => $s['php_scope'],
            'scope'       => $s['scope'],
            'pages'       => $s['pages'],
            'editor'      => $s['editor'],
            'priority'    => (int) $s['priority'],
        ];
    }

    private function export_snippet($id)
    {
        $s = self::get_snippet($id);
        if (!$s) wp_die(esc_html__('Script not found.', 'elementor-addon'));

        $payload = [
            'generator' => 'imagint-custom-js',
            'version'   => 1,
            'scripts'   => [$this->export_row($s)],
        ];

        $filename = sanitize_file_name(($s['title'] ? $s['title'] : 'script') . '.json');

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function handle_import()
    {
        if (!self::can_edit()) {
            wp_die(esc_html__('You do not have permission to do this.', 'elementor-addon'));
        }
        check_admin_referer('imagint_js_import');

        $fail = $this->url(['msg' => 'import_fail']);

        if (!empty($_FILES['import_file']['error']) || empty($_FILES['import_file']['tmp_name']) || !is_uploaded_file($_FILES['import_file']['tmp_name']) || (int) $_FILES['import_file']['size'] > 1024 * 1024) { // phpcs:ignore
            wp_safe_redirect($fail);
            exit;
        }

        $raw   = file_get_contents($_FILES['import_file']['tmp_name']); // phpcs:ignore
        $count = $this->import_json((string) $raw);

        if (false === $count) {
            wp_safe_redirect($fail);
            exit;
        }

        // Say so when the lock made the import leave PHP snippets out.
        $rows    = json_decode((string) $raw, true)['scripts'];
        $skipped = self::is_php_locked() && in_array('php', array_column($rows, 'type'), true);
        wp_safe_redirect($this->url(['msg' => $skipped ? 'php_locked' : 'imported']));
        exit;
    }

    /**
     * Import scripts from an export file. Returns the number imported, or false if invalid.
     * Imported scripts always start inactive.
     */
    public function import_json($raw)
    {
        $json = json_decode((string) $raw, true);

        if (!is_array($json) || 'imagint-custom-js' !== ($json['generator'] ?? '') || empty($json['scripts']) || !is_array($json['scripts'])) {
            return false;
        }

        $count = 0;
        foreach ($json['scripts'] as $row) {
            if (!is_array($row)) continue;
            $row            = array_intersect_key($row, self::defaults());
            $row['enabled'] = '';
            if (self::save_snippet(0, $row)) $count++;
        }

        return $count;
    }
}
