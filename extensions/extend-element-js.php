<?php
if (!defined('ABSPATH')) exit;

/**
 * Imagint Custom JS (per element)
 *
 * A JavaScript box in the Advanced tab of every widget and container. The code runs on the live site
 * for that element only, once for each copy of it on the page (a Loop Grid card, for example).
 *
 * Inside the code you get two ready-made variables:
 *   element   - the element's DOM node
 *   $element  - the same node wrapped in jQuery
 *
 * Example:
 *   element.addEventListener('click', function () { console.log('clicked'); });
 *
 * Safety:
 *  - Only users who may post unfiltered HTML (administrators on a normal site) see the box.
 *  - Nothing runs inside the Elementor editor, so a broken script can never lock you out of it.
 *    Open the page on the live site (Preview) to test.
 *  - Each script sits in its own <script> tag, so a typing mistake in one does not stop the others.
 *  - An error while the script runs is written to the browser console and stops only that script.
 *
 * The site-wide JavaScript manager (Imagint Addons > Custom JS) is separate.
 */
class Imagint_Extend_Element_JS
{
    const CONTROL = 'imagint_element_js';
    const SWITCH  = 'imagint_element_js_on';

    /** @var array element id => code, printed once in the footer. */
    private static $scripts = [];

    public function __construct()
    {
        // Widgets
        add_action('elementor/element/common/section_custom_css_pro/after_section_end', [$this, 'register_controls'], 999, 2);

        // Containers
        add_action('elementor/element/after_section_end', [$this, 'register_container_controls'], 999, 2);

        // Collect the code of each element as it is printed
        foreach (['widget', 'container', 'section', 'column'] as $type) {
            add_action("elementor/frontend/{$type}/after_render", [$this, 'collect'], 10, 1);
        }

        add_action('wp_footer', [$this, 'print_scripts'], 99);
    }

    public function register_container_controls($element, $section_id)
    {
        if ('container' !== $element->get_name()) return;
        if (!in_array($section_id, ['section_custom_css_pro', 'section_custom_css'], true)) return;

        $this->register_controls($element, $section_id);
    }

    public function register_controls($element, $args)
    {
        // Only people who may post unfiltered HTML can write JavaScript.
        if (!current_user_can('unfiltered_html')) return;

        // Register only once per element
        if (!empty($element->get_controls(self::CONTROL))) return;

        $element->start_controls_section('imagint_element_js_section', [
            'label' => __('Imagint Custom JS', 'elementor-addon'),
            'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
        ]);

        $element->add_control(self::SWITCH, [
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label'        => __('Run this script', 'elementor-addon'),
            'label_on'     => __('On', 'elementor-addon'),
            'label_off'    => __('Off', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => 'yes',
            'render_type'  => 'none',
        ]);

        $element->add_control(self::CONTROL, [
            'type'        => \Elementor\Controls_Manager::CODE,
            'label'       => __('Custom JS', 'elementor-addon'),
            'language'    => 'javascript',
            'render_type' => 'none',
            'show_label'  => false,
            'separator'   => 'none',
            'condition'   => [self::SWITCH => 'yes'],
        ]);

        $element->add_control('imagint_element_js_description', [
            'raw'             => __('Runs on the live site, not inside the editor: use Preview to test it. Two variables are ready to use: <code>element</code> (this element) and <code>$element</code> (the same, with jQuery). Example:', 'elementor-addon')
                . '<pre>element.addEventListener(\'click\', function () {' . "\n" . '  console.log(\'clicked\');' . "\n" . '});</pre>',
            'type'            => \Elementor\Controls_Manager::RAW_HTML,
            'content_classes' => 'elementor-descriptor',
        ]);

        $element->end_controls_section();
    }

    /**
     * Remember the code of one element (called after the element is printed).
     */
    public function collect($element)
    {
        if (!is_object($element) || !method_exists($element, 'get_settings')) return;
        if ($this->in_editor()) return;

        $settings = $element->get_settings();
        if (empty($settings[self::CONTROL]) || 'yes' !== ($settings[self::SWITCH] ?? 'yes')) return;

        $code = self::clean_js((string) $settings[self::CONTROL]);
        if ('' === $code) return;

        $id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $element->get_id());
        if ('' === $id) return;

        self::$scripts[$id] = $code;
    }

    /**
     * Make user JS safe to print inside a <script> tag: nothing can close the tag or open an HTML comment.
     */
    public static function clean_js($js)
    {
        $js = trim((string) $js);
        if ('' === $js) return '';

        $js = preg_replace('#</(script)#i', '<\\/$1', $js);
        $js = str_replace('<!--', '<\\!--', $js);

        return $js;
    }

    private function in_editor()
    {
        if (!class_exists('\Elementor\Plugin')) return false;
        $plugin = \Elementor\Plugin::$instance;
        return ($plugin->editor && $plugin->editor->is_edit_mode())
            || ($plugin->preview && $plugin->preview->is_preview_mode());
    }

    /**
     * Print one <script> per element (so one mistake cannot stop the others), then one small runner that
     * calls each script for every copy of its element on the page, once the page has loaded.
     */
    public function print_scripts()
    {
        if (empty(self::$scripts) || $this->in_editor()) return;

        echo "\n<script id=\"imagint-element-js-store\">window.imagintElementJS=window.imagintElementJS||{};</script>\n";

        foreach (self::$scripts as $id => $code) {
            echo "<script id=\"imagint-element-js-" . esc_attr($id) . "\">\n"
                . 'window.imagintElementJS[' . wp_json_encode($id) . ']=function(element,$element){' . "\n"
                . $code // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JS written by a user with unfiltered_html, made safe by clean_js()
                . "\n};\n</script>\n";
        }

        echo "<script id=\"imagint-element-js-runner\">\n"
            . "(function(){function go(){var m=window.imagintElementJS||{},id,list,i,f;"
            . "for(id in m){if(!Object.prototype.hasOwnProperty.call(m,id)||typeof m[id]!=='function'){continue;}"
            . "list=document.querySelectorAll('.elementor-element[data-id=\"'+id+'\"]');"
            . "for(i=0;i<list.length;i++){try{m[id].call(list[i],list[i],window.jQuery?window.jQuery(list[i]):null);}"
            . "catch(e){if(window.console){console.error('Imagint Custom JS ('+id+'):',e);}}}}}"
            . "if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',go);}else{go();}})();\n"
            . "</script>\n";
    }
}

new Imagint_Extend_Element_JS();
