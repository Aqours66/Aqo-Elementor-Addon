<?php
/**
 * Custom JS: PHP snippets
 *
 * Snippets with type "php" are not printed in the page. They run on the server,
 * once per request, early on the `init` hook. Includes a syntax check before a
 * snippet can be switched on and a crash guard that switches a snippet off by
 * itself if it throws an error or causes a fatal error.
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_PHP {

    /** ID of the PHP snippet that is running right now (0 = none). Used by the crash guard. */
    private static $php_running = 0;

    private static $php_guard_set = false;

    /* ==================================================================
     * Helpers
     * ================================================================ */

    /**
     * People paste PHP with or without the opening/closing tag. Snippets run through
     * eval(), which is already in PHP mode, so the tags are removed. Leading blank
     * lines are kept so error line numbers match the editor.
     */
    public static function clean_php($code)
    {
        $code = (string) $code;

        if (preg_match('#^(\s*)<\?(?:php)?(?=\s|$)#i', $code, $m)) {
            $code = $m[1] . substr($code, strlen($m[0]));
        }
        $code = preg_replace('#\?>\s*$#', '', $code);

        return (string) $code;
    }

    /**
     * Parse-only check (the code is never run). Returns '' when the code is fine
     * (or when it cannot be checked on this server), otherwise the error message.
     */
    public static function check_php_syntax($code)
    {
        $code = (string) $code;
        if ('' === trim($code)) return '';
        if (!function_exists('token_get_all') || !defined('TOKEN_PARSE')) return '';

        try {
            // Same line as the opening tag, so line numbers match the editor.
            token_get_all('<?php ' . $code, TOKEN_PARSE);
        } catch (\ParseError $e) {
            /* translators: 1: PHP error message, 2: line number */
            return sprintf(__('%1$s (line %2$d)', 'elementor-addon'), $e->getMessage(), (int) $e->getLine());
        } catch (\Throwable $e) {
            return '';
        }

        return '';
    }

    /** The site forbids editing code from wp-admin: PHP snippets cannot be added or changed. */
    public static function is_php_locked()
    {
        return (defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT) || !wp_is_file_mod_allowed('imagint_custom_php');
    }

    private static function is_php_killed()
    {
        // Emergency kill switch: add define('IMAGINT_DISABLE_CUSTOM_PHP', true); to wp-config.php
        // to stop every PHP snippet from running (e.g. when a snippet locks you out of wp-admin).
        return defined('IMAGINT_DISABLE_CUSTOM_PHP') && IMAGINT_DISABLE_CUSTOM_PHP;
    }

    /* ==================================================================
     * Runner
     * ================================================================ */

    public function run_php_snippets()
    {
        if (self::is_php_killed()) return;
        if (function_exists('wp_installing') && wp_installing()) return;

        $is_admin = is_admin();

        foreach (self::get_active_snippets() as $s) {
            if ('php' !== ($s['type'] ?? 'js')) continue;

            $where = $s['php_scope'] ?? 'everywhere';
            if ('frontend' === $where && $is_admin) continue;
            if ('admin' === $where && !$is_admin) continue;

            $this->run_php_snippet($s);
        }
    }

    private function run_php_snippet(array $s)
    {
        $id = (int) $s['id'];

        if (!self::$php_guard_set) {
            self::$php_guard_set = true;
            register_shutdown_function([__CLASS__, 'php_shutdown_guard']);
        }

        self::$php_running = $id;

        try {
            self::execute_php((string) $s['code']);
        } catch (\Throwable $e) {
            $line = (false !== strpos((string) $e->getFile(), "eval()'d code")) ? ' (line ' . (int) $e->getLine() . ')' : '';
            self::fail_php_snippet($id, $e->getMessage() . $line);
        }

        self::$php_running = 0;
    }

    /**
     * Runs the snippet in its own scope: no $this, and its variables never leak into the plugin.
     * Admin-authored code (needs manage_options + unfiltered_html to save).
     */
    private static function execute_php($__imagint_code)
    {
        return eval($__imagint_code); // phpcs:ignore Squiz.PHP.Discouraged.Eval -- admin-authored PHP snippet, requires unfiltered_html
    }

    /**
     * Switch a snippet off and remember why, so the list and the edit screen can show it.
     */
    private static function fail_php_snippet($id, $message)
    {
        $id = (int) $id;
        if ($id <= 0) return;

        $message = trim(wp_strip_all_tags((string) $message));
        if (strlen($message) > 500) $message = substr($message, 0, 500) . '…';

        update_post_meta($id, '_imagint_js_enabled', '');
        update_post_meta($id, '_imagint_js_error', $message);
        self::flush_active_cache();
    }

    /**
     * Shutdown handler. A fatal error cannot be caught with try/catch, so when PHP stops
     * while a snippet was running, that snippet is switched off. The next page load works.
     */
    public static function php_shutdown_guard()
    {
        if (!self::$php_running) return;

        $err = error_get_last();
        if (!$err) return;

        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if (!in_array($err['type'], $fatal, true)) return;

        $line = (false !== strpos((string) $err['file'], "eval()'d code")) ? ' (line ' . (int) $err['line'] . ')' : '';
        self::fail_php_snippet(self::$php_running, $err['message'] . $line);
        self::$php_running = 0;
    }
}
