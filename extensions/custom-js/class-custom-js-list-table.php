<?php
if (!defined('ABSPATH')) exit;

/**
 * List table for the Custom JS manager (Code Snippets–style).
 */
class Imagint_Custom_JS_List_Table extends WP_List_Table
{
    private $ext;
    private $can_edit;
    private $status;

    public function __construct($ext)
    {
        parent::__construct([
            'singular' => 'script',
            'plural'   => 'scripts',
            'ajax'     => false,
        ]);

        $this->ext      = $ext;
        $this->can_edit = current_user_can('manage_options') && current_user_can('unfiltered_html');
        $this->status   = isset($_GET['script_status']) ? sanitize_key(wp_unslash($_GET['script_status'])) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!in_array($this->status, ['all', 'active', 'inactive', 'trash'], true)) $this->status = 'all';
    }

    /* ------------------------------------------------------------------ */

    private function url($args = [])
    {
        return add_query_arg(array_merge(['page' => Imagint_Extend_Custom_JS::PAGE_SLUG], $args), admin_url('admin.php'));
    }

    private function row_url($action, $id)
    {
        return wp_nonce_url(
            $this->url(['action' => $action, 'id' => (int) $id]),
            'imagint_js_' . $action . '_' . (int) $id
        );
    }

    public function get_columns()
    {
        return [
            'cb'          => '<input type="checkbox" />',
            'active'      => '',
            'name'        => __('Name', 'elementor-addon'),
            'location'    => __('Type', 'elementor-addon'),
            'run_on'      => __('Run on', 'elementor-addon'),
            'description' => __('Description', 'elementor-addon'),
            'tags'        => __('Tags', 'elementor-addon'),
            'modified'    => __('Modified', 'elementor-addon'),
            'priority'    => __('Priority', 'elementor-addon'),
        ];
    }

    protected function get_sortable_columns()
    {
        return [
            'name'     => ['name', false],
            'modified' => ['modified', false],
            'priority' => ['priority', true],
        ];
    }

    protected function get_default_primary_column_name()
    {
        return 'name';
    }

    public function no_items()
    {
        if ('trash' === $this->status) {
            esc_html_e('The trash is empty.', 'elementor-addon');
        } else {
            esc_html_e('No scripts yet. Click "Add New Script" to create your first one.', 'elementor-addon');
        }
    }

    /* ------------------------------------------------------------------ */

    protected function get_views()
    {
        $counts = wp_count_posts(Imagint_Extend_Custom_JS::CPT);
        $all    = (int) $counts->publish;
        $trash  = (int) $counts->trash;

        $q = new WP_Query([
            'post_type'      => Imagint_Extend_Custom_JS::CPT,
            'post_status'    => 'publish',
            'meta_key'       => '_imagint_js_enabled',
            'meta_value'     => 'yes',
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ]);
        $active   = (int) $q->found_posts;
        $inactive = max(0, $all - $active);

        $defs = [
            'all'      => [__('All', 'elementor-addon'), $all],
            'active'   => [__('Active', 'elementor-addon'), $active],
            'inactive' => [__('Inactive', 'elementor-addon'), $inactive],
            'trash'    => [__('Trash', 'elementor-addon'), $trash],
        ];

        $views = [];
        foreach ($defs as $key => $def) {
            if ('trash' === $key && 0 === $def[1] && 'trash' !== $this->status) continue;
            $views[$key] = sprintf(
                '<a href="%s"%s>%s <span class="count">(%d)</span></a>',
                esc_url('all' === $key ? $this->url() : $this->url(['script_status' => $key])),
                $this->status === $key ? ' class="current" aria-current="page"' : '',
                esc_html($def[0]),
                (int) $def[1]
            );
        }
        return $views;
    }

    protected function get_bulk_actions()
    {
        if ('trash' === $this->status) {
            return [
                'restore' => __('Restore', 'elementor-addon'),
                'delete'  => __('Delete Permanently', 'elementor-addon'),
            ];
        }
        return [
            'activate'   => __('Activate', 'elementor-addon'),
            'deactivate' => __('Deactivate', 'elementor-addon'),
            'trash'      => __('Move to Trash', 'elementor-addon'),
        ];
    }

    /* ------------------------------------------------------------------ */

    public function prepare_items()
    {
        $per_page = 20;
        $paged    = max(1, isset($_GET['paged']) ? absint($_GET['paged']) : 1); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $orderby = isset($_GET['orderby']) ? sanitize_key(wp_unslash($_GET['orderby'])) : 'priority'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $order   = (isset($_GET['order']) && 'desc' === strtolower(sanitize_key(wp_unslash($_GET['order'])))) ? 'DESC' : 'ASC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $meta_query = [
            'relation'        => 'AND',
            'priority_clause' => [
                'key'     => '_imagint_js_priority',
                'type'    => 'NUMERIC',
                'compare' => 'EXISTS',
            ],
        ];

        if ('active' === $this->status) {
            $meta_query[] = ['key' => '_imagint_js_enabled', 'value' => 'yes'];
        } elseif ('inactive' === $this->status) {
            $meta_query[] = [
                'relation' => 'OR',
                ['key' => '_imagint_js_enabled', 'value' => 'yes', 'compare' => '!='],
                ['key' => '_imagint_js_enabled', 'compare' => 'NOT EXISTS'],
            ];
        }

        if ('name' === $orderby) {
            $orderby_arg = ['title' => $order, 'ID' => 'ASC'];
        } elseif ('modified' === $orderby) {
            $orderby_arg = ['modified' => $order, 'ID' => 'ASC'];
        } else {
            $orderby_arg = ['priority_clause' => $order, 'ID' => 'ASC'];
        }

        $args = [
            'post_type'      => Imagint_Extend_Custom_JS::CPT,
            'post_status'    => 'trash' === $this->status ? 'trash' : 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => $orderby_arg,
            'meta_query'     => $meta_query,
        ];

        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ('' !== $search) $args['s'] = $search;

        $query = new WP_Query($args);

        $this->items = [];
        foreach ($query->posts as $post) {
            $s = Imagint_Extend_Custom_JS::get_snippet($post);
            if ($s) $this->items[] = $s;
        }

        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns(), $this->get_default_primary_column_name()];

        $this->set_pagination_args([
            'total_items' => (int) $query->found_posts,
            'per_page'    => $per_page,
            'total_pages' => (int) $query->max_num_pages,
        ]);
    }

    /* ------------------------------------------------------------------ */

    protected function column_cb($item)
    {
        return sprintf('<input type="checkbox" name="ids[]" value="%d" />', (int) $item['id']);
    }

    protected function column_active($item)
    {
        if ('trash' === $item['status']) return '';

        return sprintf(
            '<label class="imagint-switch" title="%s"><input type="checkbox" class="imagint-js-toggle" data-id="%d" %s %s /><span class="imagint-switch-slider"></span></label>',
            esc_attr__('Activate / deactivate', 'elementor-addon'),
            (int) $item['id'],
            checked('yes', $item['enabled'], false),
            disabled(!$this->can_edit, true, false)
        );
    }

    protected function column_name($item)
    {
        $id    = (int) $item['id'];
        $title = '' !== $item['title'] ? $item['title'] : __('Untitled script', 'elementor-addon');

        if ('trash' === $item['status']) {
            $name = '<strong>' . esc_html($title) . '</strong>';
            $actions = [
                'restore' => sprintf('<a href="%s">%s</a>', esc_url($this->row_url('restore', $id)), esc_html__('Restore', 'elementor-addon')),
                'delete'  => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', esc_url($this->row_url('delete', $id)), esc_js(__('Delete this script permanently?', 'elementor-addon')), esc_html__('Delete Permanently', 'elementor-addon')),
            ];
        } else {
            $edit = $this->url(['action' => 'edit', 'id' => $id]);
            $name = sprintf('<strong><a class="row-title" href="%s">%s</a></strong>', esc_url($edit), esc_html($title));
            $actions = [
                'edit'   => sprintf('<a href="%s">%s</a>', esc_url($edit), esc_html__('Edit', 'elementor-addon')),
                'clone'  => sprintf('<a href="%s">%s</a>', esc_url($this->row_url('clone', $id)), esc_html__('Clone', 'elementor-addon')),
                'export' => sprintf('<a href="%s">%s</a>', esc_url($this->row_url('export', $id)), esc_html__('Export', 'elementor-addon')),
                'trash'  => sprintf('<a href="%s" class="submitdelete">%s</a>', esc_url($this->row_url('trash', $id)), esc_html__('Trash', 'elementor-addon')),
            ];
        }

        // A PHP snippet that was switched off by an error shows why
        if (!empty($item['error']) && 'trash' !== $item['status']) {
            $name .= '<div class="imagint-js-error">' . esc_html(sprintf(/* translators: %s: error message */ __('Switched off: %s', 'elementor-addon'), $item['error'])) . '</div>';
        }

        return $name . $this->row_actions($actions);
    }

    protected function column_location($item)
    {
        if ('php' === $item['type']) {
            $labels = [
                'everywhere' => __('Everywhere', 'elementor-addon'),
                'frontend'   => __('Front end', 'elementor-addon'),
                'admin'      => __('Admin', 'elementor-addon'),
            ];
            return sprintf(
                '<span class="imagint-badge imagint-badge-php">PHP &middot; %s</span>',
                esc_html($labels[$item['php_scope']] ?? $labels['everywhere'])
            );
        }

        $is_header = ('header' === $item['location']);
        return sprintf(
            '<span class="imagint-badge imagint-badge-%s">JS &middot; %s</span>',
            $is_header ? 'header' : 'footer',
            $is_header ? esc_html__('Header', 'elementor-addon') : esc_html__('Footer', 'elementor-addon')
        );
    }

    protected function column_run_on($item)
    {
        if ('php' === $item['type']) {
            return '&mdash;';
        }

        if ('pages' !== $item['scope']) {
            return esc_html__('Entire site', 'elementor-addon');
        }

        $list = preg_split('/[\s,]+/', trim((string) $item['pages']), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($list)) {
            return '<em>' . esc_html__('No pages set', 'elementor-addon') . '</em>';
        }

        $shown = array_slice($list, 0, 3);
        $text  = implode(', ', $shown);
        if (count($list) > 3) $text .= sprintf(' +%d', count($list) - 3);

        return esc_html($text);
    }

    protected function column_description($item)
    {
        return esc_html($item['description']);
    }

    protected function column_tags($item)
    {
        $tags = array_filter(array_map('trim', explode(',', (string) $item['tags'])));
        return esc_html(implode(', ', $tags));
    }

    protected function column_modified($item)
    {
        $ts = strtotime($item['modified'] . ' UTC');
        if (!$ts) return '&mdash;';

        return sprintf(
            '<abbr title="%s">%s</abbr>',
            esc_attr(get_date_from_gmt($item['modified'], 'Y/m/d g:i:s a')),
            esc_html(sprintf(/* translators: %s: time difference, e.g. "3 days" */ __('%s ago', 'elementor-addon'), human_time_diff($ts, time())))
        );
    }

    protected function column_priority($item)
    {
        if ('trash' === $item['status']) return esc_html((int) $item['priority']);

        return sprintf(
            '<input type="number" class="imagint-js-priority small-text" data-id="%d" value="%d" %s />',
            (int) $item['id'],
            (int) $item['priority'],
            disabled(!$this->can_edit, true, false)
        );
    }

    protected function column_default($item, $column_name)
    {
        return '';
    }

    public function single_row($item)
    {
        $class = ('yes' === $item['enabled'] && 'trash' !== $item['status']) ? 'imagint-row-active' : 'imagint-row-inactive';
        echo '<tr class="' . esc_attr($class) . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }
}
