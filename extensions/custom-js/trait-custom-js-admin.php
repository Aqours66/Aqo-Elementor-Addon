<?php
/**
 * Custom JS: admin screens
 *
 * Menu, admin assets and the list / edit screens.
 *
 * @package Elementor_Addon
 */

if (!defined('ABSPATH')) exit;

trait Imagint_Custom_JS_Admin {

    private static function can_edit()
    {
        return current_user_can('manage_options') && current_user_can('unfiltered_html');
    }

    /* ==================================================================
     * Admin: menu, assets, routing
     * ================================================================ */

    public function register_menu()
    {
        $this->page_hook = add_submenu_page(
            Admin_Menu::MENU_SLUG,
            __('Custom JS & PHP', 'elementor-addon'),
            __('Custom JS & PHP', 'elementor-addon'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_page']
        );

        if ($this->page_hook) {
            add_action('load-' . $this->page_hook, [$this, 'process_actions']);
        }
    }

    private function url($args = [])
    {
        return add_query_arg(array_merge(['page' => self::PAGE_SLUG], $args), admin_url('admin.php'));
    }

    private function action_url($action, $id)
    {
        return wp_nonce_url(
            $this->url(['action' => $action, 'id' => (int) $id]),
            'imagint_js_' . $action . '_' . (int) $id
        );
    }

    public function enqueue_admin($hook)
    {
        if (!$this->page_hook || $hook !== $this->page_hook) return;

        $css = 'assets/custom-js/custom-js-admin.css';
        $js  = 'assets/custom-js/custom-js-admin.js';

        wp_enqueue_style('imagint-custom-js-admin', Assets_Loader::url($css), [], Assets_Loader::version($css));
        wp_enqueue_script('imagint-custom-js-admin', Assets_Loader::url($js), ['jquery'], Assets_Loader::version($js), true);
        wp_localize_script('imagint-custom-js-admin', 'ImagintCustomJS', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce(self::AJAX_NONCE),
            'error'   => __('Could not save. Please reload the page and try again.', 'elementor-addon'),
            /* translators: %s: the syntax error message */
            'syntax'  => __('Syntax error: %s. This script will not run until it is fixed.', 'elementor-addon'),
            'confirm' => __('This script has a syntax error and will not run. Save anyway?', 'elementor-addon'),
            'phpFail' => __('This PHP snippet has a syntax error, so it was not switched on. Open it to see the details.', 'elementor-addon'),
        ]);

        // Syntax-highlighted editor on the edit screen
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (in_array($action, ['new', 'edit'], true)) {
            $settings = wp_enqueue_code_editor(['type' => 'application/javascript']);
            if (false !== $settings) {
                wp_add_inline_script(
                    'code-editor',
                    'jQuery(function(){ var el = document.getElementById("imagint-js-code"); if (el && window.wp && wp.codeEditor) { window.ImagintCodeEditor = wp.codeEditor.initialize(el, ' . wp_json_encode($settings) . '); jQuery(document).trigger("imagint-editor-ready"); } });'
                );
            }
        }
    }

    public function render_page()
    {
        if (!current_user_can('manage_options')) return;

        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ('new' === $action || 'edit' === $action) {
            $this->render_edit();
        } else {
            $this->render_list();
        }
    }

    /* ==================================================================
     * Admin: list screen
     * ================================================================ */

    private function notice_messages()
    {
        return [
            'saved'       => [__('Script saved.', 'elementor-addon'), 'success'],
            'trashed'     => [__('Script moved to the trash.', 'elementor-addon'), 'success'],
            'restored'    => [__('Script restored.', 'elementor-addon'), 'success'],
            'deleted'     => [__('Script permanently deleted.', 'elementor-addon'), 'success'],
            'cloned'      => [__('Script cloned (the copy is inactive).', 'elementor-addon'), 'success'],
            'activated'   => [__('Script(s) activated.', 'elementor-addon'), 'success'],
            'deactivated' => [__('Script(s) deactivated.', 'elementor-addon'), 'success'],
            'imported'    => [__('Import finished. Imported scripts are inactive until you switch them on.', 'elementor-addon'), 'success'],
            'import_fail' => [__('Import failed: the file is not a valid Custom JS export.', 'elementor-addon'), 'error'],
            'php_locked'  => [__('File editing is disabled on this site (DISALLOW_FILE_EDIT or DISALLOW_FILE_MODS), so PHP snippets were not added or changed.', 'elementor-addon'), 'error'],
            'noperm'      => [__('Your account needs the unfiltered_html capability to do that.', 'elementor-addon'), 'error'],
            'php_syntax'  => [__('Saved, but the PHP has a syntax error, so the snippet was left inactive. The error is shown below.', 'elementor-addon'), 'error'],
            'php_activate_fail' => [__('Some PHP snippets were not switched on because they have errors. Open them to see the details.', 'elementor-addon'), 'error'],
        ];
    }

    private function render_notice()
    {
        $msg = isset($_GET['msg']) ? sanitize_key(wp_unslash($_GET['msg'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $all = $this->notice_messages();
        if ($msg && isset($all[$msg])) {
            printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($all[$msg][1]), esc_html($all[$msg][0]));
        }
    }

    private function render_list()
    {
        require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
        require_once ELEMENTOR_ADDON_PATH . 'extensions/custom-js/class-custom-js-list-table.php';

        $table = new Imagint_Custom_JS_List_Table($this);
        $table->prepare_items();
        ?>
        <div class="wrap eaa-wrap imagint-js-wrap">

            <div class="eaa-header eaa-header-compact eaa-corners">
                <div>
                    <h1><?php esc_html_e('Custom JS & PHP', 'elementor-addon'); ?></h1>
                    <p class="eaa-subtitle"><?php esc_html_e('For people who write code. A JavaScript script adds behaviour to your pages in the visitor\'s browser (for example a tracking code or a small effect). A PHP snippet runs on the server (for example a custom shortcode). Add as many as you need, switch each one on or off, and choose which pages it runs on.', 'elementor-addon'); ?></p>
                </div>
            </div>

            <?php $this->render_notice(); ?>

            <p class="imagint-js-toolbar">
                <a href="<?php echo esc_url($this->url(['action' => 'new'])); ?>" class="button button-primary"><?php esc_html_e('Add New Script', 'elementor-addon'); ?></a>
                <?php if (!self::is_php_locked()) : ?><a href="<?php echo esc_url($this->url(['action' => 'new', 'type' => 'php'])); ?>" class="button"><?php esc_html_e('Add New PHP Snippet', 'elementor-addon'); ?></a><?php endif; ?>
                <button type="button" class="button" id="imagint-js-import-toggle"><?php esc_html_e('Import', 'elementor-addon'); ?></button>
            </p>

            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="imagint-js-import-form" class="imagint-js-import" style="display:none;">
                <input type="hidden" name="action" value="imagint_js_import" />
                <?php wp_nonce_field('imagint_js_import'); ?>
                <input type="file" name="import_file" accept=".json,application/json" required />
                <button type="submit" class="button"><?php esc_html_e('Upload & Import', 'elementor-addon'); ?></button>
            </form>

            <?php $table->views(); ?>

            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE_SLUG); ?>" />
                <?php
                if (!empty($_GET['script_status'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    echo '<input type="hidden" name="script_status" value="' . esc_attr(sanitize_key(wp_unslash($_GET['script_status']))) . '" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                }
                $table->search_box(__('Search Scripts', 'elementor-addon'), 'imagint-js');
                ?>
            </form>

            <form method="post" action="<?php echo esc_url($this->url(!empty($_GET['script_status']) ? ['script_status' => sanitize_key(wp_unslash($_GET['script_status']))] : [])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>">
                <?php $table->display(); ?>
            </form>
        </div>
        <?php
    }

    /* ==================================================================
     * Admin: edit screen
     * ================================================================ */

    private function render_edit()
    {
        $id = isset($_GET['id']) ? absint($_GET['id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $s  = $id ? self::get_snippet($id) : null;

        if ($id && (!$s || 'trash' === $s['status'])) {
            echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__('Script not found.', 'elementor-addon') . '</p></div></div>';
            return;
        }
        if (!$s) {
            $s = self::defaults();
            if (isset($_GET['type']) && 'php' === sanitize_key(wp_unslash($_GET['type']))) $s['type'] = 'php'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }

        $locked   = self::is_php_locked();
        if ($locked && !$id) $s['type'] = 'js';
        $can      = self::can_edit() && !($locked && 'php' === $s['type']);
        $is_new   = !$id;
        $is_php   = ('php' === $s['type']);
        $hide_js  = $is_php ? ' style="display:none"' : '';
        $hide_php = $is_php ? '' : ' style="display:none"';
        ?>
        <div class="wrap eaa-wrap imagint-js-wrap">

            <div class="eaa-header eaa-header-compact eaa-corners">
                <div>
                    <h1><?php echo $is_new ? esc_html__('Add New Script', 'elementor-addon') : esc_html__('Edit Script', 'elementor-addon'); ?></h1>
                    <p class="eaa-subtitle"><a href="<?php echo esc_url($this->url()); ?>">&larr; <?php esc_html_e('Back to all scripts', 'elementor-addon'); ?></a></p>
                </div>
            </div>

            <?php $this->render_notice(); ?>

            <?php if ($locked && 'php' === $s['type']) : ?>
                <div class="notice notice-warning"><p><?php esc_html_e('File editing is disabled on this site, so this PHP snippet is read-only. You can still switch it off or delete it from the list.', 'elementor-addon'); ?></p></div>
            <?php elseif (!$can) : ?>
                <div class="notice notice-warning"><p><?php esc_html_e('Your account does not have the unfiltered_html capability, so scripts cannot be edited.', 'elementor-addon'); ?></p></div>
            <?php endif; ?>

            <?php if (!empty($s['error'])) : ?>
                <div class="notice notice-error"><p><?php echo esc_html(sprintf(/* translators: %s: error message */ __('This PHP snippet is switched off because of an error: %s', 'elementor-addon'), $s['error'])); ?></p></div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="imagint_js_save" />
                <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>" />
                <?php wp_nonce_field('imagint_js_save'); ?>

                <div class="eaa-panel eaa-corners">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row"><label for="imagint-js-type"><?php esc_html_e('Type', 'elementor-addon'); ?></label></th>
                                <td>
                                    <select id="imagint-js-type" name="type" <?php disabled(!$can); ?>>
                                        <option value="js" <?php selected($s['type'], 'js'); ?>><?php esc_html_e('JavaScript (runs in the visitor\'s browser)', 'elementor-addon'); ?></option>
                                        <option value="php" <?php selected($s['type'], 'php'); ?> <?php disabled($locked); ?>><?php esc_html_e('PHP (runs on the server)', 'elementor-addon'); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="imagint-js-title"><?php esc_html_e('Name', 'elementor-addon'); ?></label></th>
                                <td><input type="text" id="imagint-js-title" name="title" class="regular-text" value="<?php echo esc_attr($s['title']); ?>" placeholder="<?php esc_attr_e('e.g. Smooth scroll for landing page', 'elementor-addon'); ?>" <?php disabled(!$can); ?> /></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="imagint-js-desc"><?php esc_html_e('Description', 'elementor-addon'); ?></label></th>
                                <td><textarea id="imagint-js-desc" name="description" rows="2" class="large-text" <?php disabled(!$can); ?>><?php echo esc_textarea($s['description']); ?></textarea></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="imagint-js-tags"><?php esc_html_e('Tags', 'elementor-addon'); ?></label></th>
                                <td>
                                    <input type="text" id="imagint-js-tags" name="tags" class="regular-text" value="<?php echo esc_attr($s['tags']); ?>" <?php disabled(!$can); ?> />
                                    <p class="description"><?php esc_html_e('Optional, separated by commas.', 'elementor-addon'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="imagint-js-code"><?php esc_html_e('Code', 'elementor-addon'); ?></label></th>
                                <td>
                                    <textarea id="imagint-js-code" name="code" rows="16" class="large-text code" <?php disabled(!$can); ?>><?php echo esc_textarea($s['code']); ?></textarea>
                                    <p class="description imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e('Plain JavaScript, without <script> tags.', 'elementor-addon'); ?></p>
                                    <p class="description imagint-php-only"<?php echo $hide_php; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e('Plain PHP, without <?php tags. It can add hooks, filters and shortcodes (for example add_shortcode, add_action, add_filter).', 'elementor-addon'); ?></p>
                                    <div class="notice notice-warning inline imagint-php-only imagint-php-note"<?php echo $hide_php; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                        <p><?php esc_html_e('PHP runs on your server with full access to the site. Only add code you trust. If a snippet crashes, it is switched off automatically. To stop every PHP snippet at once, add define( \'IMAGINT_DISABLE_CUSTOM_PHP\', true ); to wp-config.php.', 'elementor-addon'); ?></p>
                                    </div>
                                </td>
                            </tr>
                            <tr class="imagint-php-only"<?php echo $hide_php; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <th scope="row"><label for="imagint-js-php-scope"><?php esc_html_e('Run PHP', 'elementor-addon'); ?></label></th>
                                <td>
                                    <select id="imagint-js-php-scope" name="php_scope" <?php disabled(!$can); ?>>
                                        <option value="everywhere" <?php selected($s['php_scope'], 'everywhere'); ?>><?php esc_html_e('Everywhere (front end and admin)', 'elementor-addon'); ?></option>
                                        <option value="frontend" <?php selected($s['php_scope'], 'frontend'); ?>><?php esc_html_e('Front end only', 'elementor-addon'); ?></option>
                                        <option value="admin" <?php selected($s['php_scope'], 'admin'); ?>><?php esc_html_e('Admin only', 'elementor-addon'); ?></option>
                                    </select>
                                    <p class="description"><?php esc_html_e('The snippet runs once each time a page loads, early on. Choose "Everywhere" if it adds a shortcode or must also work in the background requests WordPress makes (AJAX).', 'elementor-addon'); ?></p>
                                </td>
                            </tr>
                            <tr class="imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <th scope="row"><label for="imagint-js-location"><?php esc_html_e('Load in', 'elementor-addon'); ?></label></th>
                                <td>
                                    <select id="imagint-js-location" name="location" <?php disabled(!$can); ?>>
                                        <option value="footer" <?php selected($s['location'], 'footer'); ?>><?php esc_html_e('Footer (recommended)', 'elementor-addon'); ?></option>
                                        <option value="header" <?php selected($s['location'], 'header'); ?>><?php esc_html_e('Header', 'elementor-addon'); ?></option>
                                    </select>
                                    <p class="description imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e('Where on the page the script is placed. Footer is best for most scripts, because the page is already visible when they run. Choose Header only if a tool (for example an analytics service) tells you to.', 'elementor-addon'); ?></p>
                                </td>
                            </tr>
                            <tr class="imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <th scope="row"><label for="imagint-js-scope"><?php esc_html_e('Run on', 'elementor-addon'); ?></label></th>
                                <td>
                                    <select id="imagint-js-scope" name="scope" <?php disabled(!$can); ?>>
                                        <option value="all" <?php selected($s['scope'], 'all'); ?>><?php esc_html_e('Entire site', 'elementor-addon'); ?></option>
                                        <option value="pages" <?php selected($s['scope'], 'pages'); ?>><?php esc_html_e('Only specific pages', 'elementor-addon'); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr class="imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <th scope="row"><label for="imagint-js-pages"><?php esc_html_e('Pages', 'elementor-addon'); ?></label></th>
                                <td>
                                    <textarea id="imagint-js-pages" name="pages" rows="4" class="large-text code" placeholder="42&#10;about-us&#10;/products/*" <?php disabled(!$can); ?>><?php echo esc_textarea($s['pages']); ?></textarea>
                                    <p class="description">
                                        <?php esc_html_e('Only used when "Run on" is "Only specific pages". One per line (or separated by commas):', 'elementor-addon'); ?><br />
                                        <?php esc_html_e('a page/post ID (42), a slug (about-us), "home" for the front page, or a path (/products/ or /products/* for everything under it).', 'elementor-addon'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="imagint-js-priority"><?php esc_html_e('Priority', 'elementor-addon'); ?></label></th>
                                <td>
                                    <input type="number" id="imagint-js-priority" name="priority" class="small-text" value="<?php echo esc_attr((int) $s['priority']); ?>" <?php disabled(!$can); ?> />
                                    <p class="description"><?php esc_html_e('Only matters when you have several scripts or snippets that depend on each other: the lower number goes first. If you are unsure, leave it at 10.', 'elementor-addon'); ?></p>
                                </td>
                            </tr>
                            <tr class="imagint-js-only"<?php echo $hide_js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <th scope="row"><?php esc_html_e('Elementor editor', 'elementor-addon'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="editor" value="yes" <?php checked($s['editor'], 'yes'); ?> <?php disabled(!$can); ?> />
                                        <?php esc_html_e('Also run inside the Elementor editor preview', 'elementor-addon'); ?>
                                    </label>
                                    <p class="description"><?php esc_html_e('Off by default so a script error can never block the editor.', 'elementor-addon'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e('Status', 'elementor-addon'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="enabled" value="yes" <?php checked($s['enabled'], 'yes'); ?> <?php disabled(!$can); ?> />
                                        <?php esc_html_e('Active (print or run this script on the site)', 'elementor-addon'); ?>
                                    </label>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary" <?php disabled(!$can); ?>><?php esc_html_e('Save Changes', 'elementor-addon'); ?></button>
                </p>
            </form>
        </div>
        <?php
    }
}
