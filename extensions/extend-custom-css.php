<?php
if (!defined('ABSPATH')) exit;

/**
 * Imagint Custom CSS
 *
 * Per-element custom CSS (widgets + containers) in the Advanced tab.
 * Use the keyword "selector" to target the element itself, e.g.
 *   selector { background: red; }
 *   selector:hover .elementor-heading-title { color: #fff; }
 */
class Imagint_Extend_Custom_CSS
{
    const CONTROL = 'imagint_custom_css';

    public function __construct()
    {
        // Widgets
        add_action('elementor/element/common/section_custom_css_pro/after_section_end', [$this, 'register_controls'], 999, 2);

        // Containers
        add_action('elementor/element/after_section_end', [$this, 'register_container_controls'], 999, 2);

        // Output CSS in the generated post stylesheet (frontend)
        add_action('elementor/element/parse_css', [$this, 'add_post_css'], 10, 2);

        // Live preview inside the editor
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue_editor_script']);
    }

    public function register_container_controls($element, $section_id)
    {
        if ('container' !== $element->get_name()) return;
        if (!in_array($section_id, ['section_custom_css_pro', 'section_custom_css'], true)) return;

        $this->register_controls($element, $section_id);
    }

    public function register_controls($element, $args)
    {
        // Register only once per element
        if (!empty($element->get_controls(self::CONTROL))) return;

        $element->start_controls_section('imagint_custom_css_section', [
            'label' => __('Imagint Custom CSS', 'elementor-addon'),
            'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
        ]);

        $element->add_control(self::CONTROL, [
            'type'        => \Elementor\Controls_Manager::CODE,
            'label'       => __('Custom CSS', 'elementor-addon'),
            'language'    => 'css',
            'render_type' => 'ui',
            'show_label'  => false,
            'separator'   => 'none',
        ]);

        $element->add_control('imagint_custom_css_description', [
            'raw'             => __('Use "selector" to target this element. Example:', 'elementor-addon')
                . '<pre>selector { color: red; }' . "\n" . 'selector:hover { color: blue; }</pre>',
            'type'            => \Elementor\Controls_Manager::RAW_HTML,
            'content_classes' => 'elementor-descriptor',
        ]);

        $element->end_controls_section();
    }

    public function add_post_css($post_css, $element)
    {
        if ($post_css instanceof \Elementor\Core\DynamicTags\Dynamic_CSS) return;

        $settings = $element->get_settings();
        if (empty($settings[self::CONTROL])) return;

        $css = self::sanitize_css((string) $settings[self::CONTROL]);
        if ('' === $css) return;

        // A missing or extra { } would swallow (or break) every rule printed after it on the page.
        if (!self::braces_balanced($css)) {
            $post_css->get_stylesheet()->add_raw_css(
                '/* Imagint custom CSS skipped for ' . esc_html($element->get_name()) . ': unbalanced { } */'
            );
            return;
        }

        $css = str_replace('selector', $post_css->get_element_unique_selector($element), $css);

        $css = sprintf(
            '/* Start Imagint custom CSS for %s */%s/* End Imagint custom CSS */',
            esc_html($element->get_name()),
            $css
        );

        $post_css->get_stylesheet()->add_raw_css($css);
    }

    /**
     * True when every { has a matching } (comments and quoted strings are ignored).
     */
    public static function braces_balanced($css)
    {
        $depth = 0;
        $len   = strlen($css);
        $quote = '';

        for ($i = 0; $i < $len; $i++) {
            $c = $css[$i];

            if ('' !== $quote) {
                if ('\\' === $c) {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = '';
                }
                continue;
            }

            if ('/' === $c && $i + 1 < $len && '*' === $css[$i + 1]) {
                $end = strpos($css, '*/', $i + 2);
                if (false === $end) {
                    return false; // unclosed comment
                }
                $i = $end + 1;
                continue;
            }

            if ('"' === $c || "'" === $c) {
                $quote = $c;
            } elseif ('{' === $c) {
                $depth++;
            } elseif ('}' === $c) {
                $depth--;
                if ($depth < 0) {
                    return false;
                }
            }
        }

        return 0 === $depth && '' === $quote;
    }

    /**
     * Make user CSS safe to print inside a <style> tag.
     *
     * - Removes HTML, so nothing can break out of the <style> tag.
     * - Removes @import (it can pull in CSS from any other site).
     * - Drops the whole block if it contains script-running tricks
     *   (expression(), behavior, -moz-binding, javascript: URLs), checked on a
     *   decoded copy so CSS escapes like "\6a avascript:" cannot hide them.
     * Normal CSS (including icon-font escapes such as content:"\f101") is kept as is.
     */
    public static function sanitize_css($css)
    {
        $css = trim(wp_strip_all_tags((string) $css));
        if ('' === $css) return '';

        // Decoded copy used only for checking.
        $check = preg_replace('#/\*.*?\*/#s', '', $css);
        $check = preg_replace_callback('#\\\\([0-9a-f]{1,6})\s?#i', function ($m) {
            $cp = hexdec($m[1]);
            return ($cp > 31 && $cp < 127) ? chr($cp) : '';
        }, $check);
        $check = str_replace(array("\0", '\\'), '', $check);

        if (preg_match('#expression\s*\(|behaviou?r\s*:|-moz-binding|(?:java|vb)script\s*:#i', $check)) {
            return '';
        }

        $css = preg_replace('#@import\b[^;]*;?#i', '', $css);

        return trim($css);
    }

    public function enqueue_editor_script()
    {
        wp_enqueue_script(
            'imagint-custom-css-editor',
            Assets_Loader::url('assets/custom-css/custom-css-editor.js'),
            ['elementor-editor'],
            Assets_Loader::version('assets/custom-css/custom-css-editor.js'),
            true
        );
    }
}

new Imagint_Extend_Custom_CSS();
