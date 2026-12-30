<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Conditional Visibility
 *
 * Adds an Advanced > Conditional Visibility section to widgets and containers.
 * The element is only printed in the page HTML when your rules say so
 * (it is removed on the server, not hidden with CSS, so hidden content never
 * reaches the visitor's browser).
 *
 * Rules (combine as many as you like, "all" or "any", show or hide):
 *  - Logged in / logged out
 *  - User role (and "Guest")
 *  - Date range (site timezone)
 *  - Day of the week
 *  - Time of day (site timezone, overnight ranges work)
 *  - URL parameter (?ref=abc)
 *  - Cookie
 *  - Custom field: ACF or plain post meta, on the current post / loop item,
 *    the current user, an ACF options page, or a specific post
 *  - WooCommerce cart: has items / is empty
 *  - Device type (desktop, tablet, mobile), from the visitor's User-Agent
 *  - Browser (Chrome, Safari, Firefox, Edge...), from the visitor's User-Agent
 *  - Visitor country, from the country header your CDN or host adds (Cloudflare, CloudFront, GeoIP...),
 *    from WooCommerce's geolocation when it can answer without an outside lookup, or from the
 *    imagint_visitor_country filter
 *  - First visit / returning visitor. A visit ends after 30 minutes without a page view
 *  - Traffic source (utm_source), from the link, or remembered for 30 days
 *
 * The last two rules use first-party cookies (imagint_seen, imagint_new, imagint_utm) written by a
 * small script, so pages served from a cache count too. The script is only printed once the site uses
 * one of those rules. A consent tool can stop it with the imagint_cv_tracking filter.
 *
 * Notes:
 *  - Inside the Elementor editor and preview everything is always shown, and
 *    elements with rules get a dashed outline so you can find them.
 *  - Show/hide by screen size is also built into Elementor (Advanced > Responsive). That one only hides the
 *    element with CSS; the Device rule here leaves it out of the HTML for the wrong devices.
 *  - Administrators can test device, browser and country rules on the live page with
 *    ?imagint_device=mobile, ?imagint_browser=safari and ?imagint_country=SG.
 *  - Elements with rules are marked as dynamic for Elementor's Element
 *    Caching, so they are evaluated on every request.
 *  - Rules that depend on the request (URL parameter, cookie, cart, device, browser, country, visit, source) tell page
 *    caches not to store the page (DONOTCACHEPAGE). Date/time rules change
 *    when the cache is refreshed.
 */
class Imagint_Extend_Conditional_Visibility {

	const STYLE_HANDLE = 'imagint-cv-editor';

	/** Set once the site uses a rule that needs the visitor cookies. */
	const TRACK_OPTION = 'imagint_cv_track';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Decide whether to print the element.
		add_filter( 'elementor/frontend/widget/should_render', array( $this, 'should_render' ), 10, 2 );
		add_filter( 'elementor/frontend/container/should_render', array( $this, 'should_render' ), 10, 2 );

		// Elements with rules must be rendered fresh on every request. Without
		// this, Elementor's Element Caching stores the HTML of "static" widgets
		// (e.g. Heading) once and serves it to everyone, so the rules would
		// never run for the next visitor.
		add_filter( 'elementor/element/is_dynamic_content', array( $this, 'mark_dynamic' ), 10, 3 );

		// Editor-only outline.
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_editor_style' ) );

		// Visitor cookies for the visit and traffic source rules.
		add_action( 'elementor/editor/after_save', array( $this, 'detect_tracking_rules' ), 10, 2 );
		add_action( 'wp_footer', array( $this, 'print_tracking_script' ), 99 );
	}

	/* ------------------------------------------------------------------
	 * Editor helper style
	 * ---------------------------------------------------------------- */

	public function enqueue_editor_style() {
		wp_register_style( self::STYLE_HANDLE, false, array(), ELEMENTOR_ADDON_VERSION );
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_add_inline_style(
			self::STYLE_HANDLE,
			'.elementor-editor-active .elementor-element.imagint-cv-yes{outline:1px dashed #a855f7;outline-offset:-1px}' .
			'.elementor-editor-active .elementor-widget.imagint-cv-yes::after{content:"Conditional";position:absolute;top:0;right:0;z-index:5;padding:1px 6px;font:600 10px/1.6 sans-serif;color:#fff;background:#a855f7;border-radius:0 0 0 4px;pointer-events:none}'
		);
	}

	/* ------------------------------------------------------------------
	 * Visitor cookies
	 * ---------------------------------------------------------------- */

	private function enable_tracking() {
		if ( ! get_option( self::TRACK_OPTION ) ) {
			update_option( self::TRACK_OPTION, 1 );
		}
	}

	/** Switch the script on as soon as such a rule is saved, so it is there before the first visitor. */
	public function detect_tracking_rules( $post_id, $editor_data ) {
		if ( preg_match( '/"rule_type":"(visit|utm_source)"/', (string) wp_json_encode( $editor_data ) ) ) {
			$this->enable_tracking();
		}
	}

	public function print_tracking_script() {
		if ( ! get_option( self::TRACK_OPTION ) || $this->is_editor() || ! apply_filters( 'imagint_cv_tracking', true ) ) {
			return;
		}
		?>
<script id="imagint-cv-visitor">
(function () {
	var d = document, secure = location.protocol === 'https:' ? '; Secure' : '';
	function set(name, value, seconds) {
		d.cookie = name + '=' + value + '; Max-Age=' + seconds + '; Path=/; SameSite=Lax' + secure;
	}
	function has(name) {
		return ('; ' + d.cookie).indexOf('; ' + name + '=') > -1;
	}
	if (!has('imagint_seen') || has('imagint_new')) set('imagint_new', 1, 1800);
	set('imagint_seen', 1, 31536000);
	var utm = /[?&]utm_source=([^&#]+)/.exec(location.search);
	if (utm) set('imagint_utm', utm[1].slice(0, 100).replace(/;/g, '%3B'), 2592000);
})();
</script>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------------- */

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' !== $element->get_name() ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}

		$this->register_controls( $element, $section_id );
	}

	private function role_options() {
		$options = array(
			'guest' => __( 'Guest (not logged in)', 'elementor-addon' ),
		);

		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $key => $name ) {
				$options[ $key ] = translate_user_role( $name );
			}
		}

		return $options;
	}

	private function device_options() {
		return array(
			'desktop' => __( 'Desktop / laptop', 'elementor-addon' ),
			'tablet'  => __( 'Tablet', 'elementor-addon' ),
			'mobile'  => __( 'Mobile phone', 'elementor-addon' ),
		);
	}

	private function browser_options() {
		return array(
			'chrome'  => __( 'Chrome', 'elementor-addon' ),
			'safari'  => __( 'Safari', 'elementor-addon' ),
			'firefox' => __( 'Firefox', 'elementor-addon' ),
			'edge'    => __( 'Edge', 'elementor-addon' ),
			'opera'   => __( 'Opera', 'elementor-addon' ),
			'samsung' => __( 'Samsung Internet', 'elementor-addon' ),
			'ie'      => __( 'Internet Explorer', 'elementor-addon' ),
			'other'   => __( 'Other / unknown', 'elementor-addon' ),
		);
	}

	/** ISO code => name, from the country list the Form widget already has. */
	private function country_options() {
		$options = array();
		if ( class_exists( 'Imagint_Form_Countries' ) ) {
			foreach ( Imagint_Form_Countries::all() as $iso => $country ) {
				$options[ $iso ] = $country['name'];
			}
		}
		return $options;
	}

	public function register_controls( $element, $args ) {
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'imagint_cv_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_cv_enable' => 'yes' );

		$element->start_controls_section(
			'imagint_cv_section',
			array(
				'label' => __( 'Conditional Visibility', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'imagint_cv_enable',
			array(
				'label'        => __( 'Conditional Visibility', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-cv-',
			)
		);

		$element->add_control(
			'imagint_cv_action',
			array(
				'label'     => __( 'Action', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'show',
				'options'   => array(
					'show' => __( 'Show this element when…', 'elementor-addon' ),
					'hide' => __( 'Hide this element when…', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_cv_match',
			array(
				'label'     => __( 'Rules must match', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'all',
				'options'   => array(
					'all' => __( 'All rules (AND)', 'elementor-addon' ),
					'any' => __( 'Any rule (OR)', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$repeater = new \Elementor\Repeater();

		$repeater->add_control(
			'rule_type',
			array(
				'label'   => __( 'Rule', 'elementor-addon' ),
				'type'    => $manager::SELECT,
				'default' => 'login',
				'options' => array(
					'login'        => __( 'Logged in / out', 'elementor-addon' ),
					'role'         => __( 'User role', 'elementor-addon' ),
					'date_range'   => __( 'Date range', 'elementor-addon' ),
					'weekday'      => __( 'Day of the week', 'elementor-addon' ),
					'time_of_day'  => __( 'Time of day', 'elementor-addon' ),
					'url_param'    => __( 'URL parameter', 'elementor-addon' ),
					'cookie'       => __( 'Cookie', 'elementor-addon' ),
					'custom_field' => __( 'Custom field (ACF / meta)', 'elementor-addon' ),
					'woo_cart'     => __( 'WooCommerce cart', 'elementor-addon' ),
					'device'       => __( 'Device type', 'elementor-addon' ),
					'browser'      => __( 'Browser', 'elementor-addon' ),
					'country'      => __( 'Visitor country', 'elementor-addon' ),
					'visit'        => __( 'First visit / returning', 'elementor-addon' ),
					'utm_source'   => __( 'Traffic source (UTM)', 'elementor-addon' ),
				),
			)
		);

		// Login.
		$repeater->add_control(
			'login_state',
			array(
				'label'     => __( 'Visitor is', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'logged_in',
				'options'   => array(
					'logged_in'  => __( 'Logged in', 'elementor-addon' ),
					'logged_out' => __( 'Logged out', 'elementor-addon' ),
				),
				'condition' => array( 'rule_type' => 'login' ),
			)
		);

		// Role.
		$repeater->add_control(
			'roles',
			array(
				'label'       => __( 'Roles', 'elementor-addon' ),
				'type'        => $manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->role_options(),
				'label_block' => true,
				'description' => __( 'Matches when the visitor has any of the chosen roles.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'role' ),
			)
		);

		// Date range.
		$repeater->add_control(
			'date_from',
			array(
				'label'       => __( 'From', 'elementor-addon' ),
				'type'        => $manager::DATE_TIME,
				'description' => __( 'Site timezone. Leave empty for no start.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'date_range' ),
			)
		);

		$repeater->add_control(
			'date_to',
			array(
				'label'       => __( 'Until', 'elementor-addon' ),
				'type'        => $manager::DATE_TIME,
				'description' => __( 'Site timezone. Leave empty for no end.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'date_range' ),
			)
		);

		// Weekday.
		$repeater->add_control(
			'weekdays',
			array(
				'label'       => __( 'Days', 'elementor-addon' ),
				'type'        => $manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => array(
					'1' => __( 'Monday', 'elementor-addon' ),
					'2' => __( 'Tuesday', 'elementor-addon' ),
					'3' => __( 'Wednesday', 'elementor-addon' ),
					'4' => __( 'Thursday', 'elementor-addon' ),
					'5' => __( 'Friday', 'elementor-addon' ),
					'6' => __( 'Saturday', 'elementor-addon' ),
					'7' => __( 'Sunday', 'elementor-addon' ),
				),
				'description' => __( 'Uses the site timezone.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'weekday' ),
			)
		);

		// Time of day.
		$repeater->add_control(
			'time_from',
			array(
				'label'       => __( 'From', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'placeholder' => '09:00',
				'description' => __( '24-hour (09:00) or 9:00 AM. Empty = start of day.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'time_of_day' ),
			)
		);

		$repeater->add_control(
			'time_to',
			array(
				'label'       => __( 'Until', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'placeholder' => '17:00',
				'description' => __( 'The end time itself is not included. A range like 22:00 to 06:00 runs overnight. Site timezone.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'time_of_day' ),
			)
		);

		// URL parameter / Cookie.
		$repeater->add_control(
			'param_key',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'placeholder' => 'ref',
				'description' => __( 'The parameter or cookie name (case sensitive).', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => array( 'url_param', 'cookie' ) ),
			)
		);

		$repeater->add_control(
			'param_operator',
			array(
				'label'     => __( 'Condition', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'exists',
				'options'   => array(
					'exists'       => __( 'Exists', 'elementor-addon' ),
					'not_exists'   => __( 'Does not exist', 'elementor-addon' ),
					'equals'       => __( 'Equals', 'elementor-addon' ),
					'not_equals'   => __( 'Does not equal', 'elementor-addon' ),
					'contains'     => __( 'Contains', 'elementor-addon' ),
					'not_contains' => __( 'Does not contain', 'elementor-addon' ),
				),
				'condition' => array( 'rule_type' => array( 'url_param', 'cookie', 'utm_source' ) ),
			)
		);

		$repeater->add_control(
			'param_value',
			array(
				'label'       => __( 'Value', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'description' => __( 'Not case sensitive. For Equals, separate several values with a comma to match any of them.', 'elementor-addon' ),
				'condition'   => array(
					'rule_type'      => array( 'url_param', 'cookie', 'utm_source' ),
					'param_operator' => array( 'equals', 'not_equals', 'contains', 'not_contains' ),
				),
			)
		);

		// Custom field.
		$repeater->add_control(
			'cf_source',
			array(
				'label'     => __( 'Field is on', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'post',
				'options'   => array(
					'post'    => __( 'Current post (works inside loop items)', 'elementor-addon' ),
					'user'    => __( 'Current user', 'elementor-addon' ),
					'option'  => __( 'Options page (ACF)', 'elementor-addon' ),
					'post_id' => __( 'A specific post ID', 'elementor-addon' ),
				),
				'condition' => array( 'rule_type' => 'custom_field' ),
			)
		);

		$repeater->add_control(
			'cf_post_id',
			array(
				'label'     => __( 'Post ID', 'elementor-addon' ),
				'type'      => $manager::NUMBER,
				'min'       => 1,
				'condition' => array(
					'rule_type' => 'custom_field',
					'cf_source' => 'post_id',
				),
			)
		);

		$repeater->add_control(
			'cf_key',
			array(
				'label'       => __( 'Field name', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'placeholder' => 'is_featured',
				'description' => __( 'The ACF field name (or meta key if ACF is not active).', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'custom_field' ),
			)
		);

		$repeater->add_control(
			'cf_operator',
			array(
				'label'     => __( 'Condition', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'not_empty',
				'options'   => array(
					'not_empty'    => __( 'Is not empty', 'elementor-addon' ),
					'empty'        => __( 'Is empty', 'elementor-addon' ),
					'true'         => __( 'Is true / checked', 'elementor-addon' ),
					'false'        => __( 'Is false / unchecked', 'elementor-addon' ),
					'equals'       => __( 'Equals', 'elementor-addon' ),
					'not_equals'   => __( 'Does not equal', 'elementor-addon' ),
					'contains'     => __( 'Contains', 'elementor-addon' ),
					'not_contains' => __( 'Does not contain', 'elementor-addon' ),
					'gt'           => __( 'Greater than', 'elementor-addon' ),
					'lt'           => __( 'Less than', 'elementor-addon' ),
				),
				'condition' => array( 'rule_type' => 'custom_field' ),
			)
		);

		$repeater->add_control(
			'cf_value',
			array(
				'label'       => __( 'Value', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'description' => __( 'Not case sensitive. For Equals, separate several values with a comma to match any of them. Lists (checkboxes, relationships) match when any item matches; posts and users match by ID.', 'elementor-addon' ),
				'condition'   => array(
					'rule_type'   => 'custom_field',
					'cf_operator' => array( 'equals', 'not_equals', 'contains', 'not_contains', 'gt', 'lt' ),
				),
			)
		);

		// WooCommerce cart.
		$repeater->add_control(
			'woo_state',
			array(
				'label'     => __( 'Cart', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'has_items',
				'options'   => array(
					'has_items' => __( 'Has items', 'elementor-addon' ),
					'empty'     => __( 'Is empty', 'elementor-addon' ),
				),
				'condition' => array( 'rule_type' => 'woo_cart' ),
			)
		);

		// Device type.
		$repeater->add_control(
			'devices',
			array(
				'label'       => __( 'Devices', 'elementor-addon' ),
				'type'        => $manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'mobile' ),
				'options'     => $this->device_options(),
				'description' => __( 'Matches when the visitor is on any of the chosen devices. Read from the browser\'s User-Agent on the server, so the element is left out of the page instead of hidden with CSS. iPads that ask for the desktop site look like desktops.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'device' ),
			)
		);

		// Browser.
		$repeater->add_control(
			'browsers',
			array(
				'label'       => __( 'Browsers', 'elementor-addon' ),
				'type'        => $manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'safari' ),
				'options'     => $this->browser_options(),
				'description' => __( 'Matches when the visitor uses any of the chosen browsers. Read from the User-Agent, which a visitor can change: do not use it to protect anything. Brave and similar browsers report themselves as Chrome.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'browser' ),
			)
		);

		// Country.
		$repeater->add_control(
			'countries',
			array(
				'label'       => __( 'Countries', 'elementor-addon' ),
				'type'        => $manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->country_options(),
				'description' => __( 'Matches when the visitor is in any of the chosen countries. For "anywhere except", turn on Invert this rule below. The country comes from the header your CDN or host adds (for example Cloudflare\'s IP Geolocation setting), so it only works when one is available.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'country' ),
			)
		);

		$repeater->add_control(
			'country_unknown',
			array(
				'label'       => __( 'If the country is not known', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'default'     => 'no_match',
				'options'     => array(
					'no_match' => __( 'The rule does not match', 'elementor-addon' ),
					'match'    => __( 'The rule matches', 'elementor-addon' ),
				),
				'description' => __( 'Applied before "Invert this rule".', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'country' ),
			)
		);

		// First visit / returning.
		$repeater->add_control(
			'visit_state',
			array(
				'label'       => __( 'Visitor is', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'default'     => 'first',
				'options'     => array(
					'first'     => __( 'On their first visit', 'elementor-addon' ),
					'returning' => __( 'Returning', 'elementor-addon' ),
				),
				'description' => __( 'Remembered per browser with a cookie. A new visit starts after 30 minutes without a page view.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'visit' ),
			)
		);

		// Traffic source. Condition and Value are shared with the URL parameter rule.
		$repeater->add_control(
			'utm_memory',
			array(
				'label'       => __( 'Remember the source', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'default'     => 'remember',
				'options'     => array(
					'remember' => __( 'For 30 days', 'elementor-addon' ),
					'page'     => __( 'No, this page’s link only', 'elementor-addon' ),
				),
				'description' => __( 'Reads utm_source from the link, e.g. ?utm_source=facebook. The latest source wins.', 'elementor-addon' ),
				'condition'   => array( 'rule_type' => 'utm_source' ),
			)
		);

		// Invert (NOT).
		$repeater->add_control(
			'invert',
			array(
				'label'        => __( 'Invert this rule (NOT)', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$element->add_control(
			'imagint_cv_rules',
			array(
				'label'       => __( 'Rules', 'elementor-addon' ),
				'type'        => $manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'rule_type' => 'login' ),
				),
				'title_field' => '{{{ rule_type }}}',
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_cv_admin_bypass',
			array(
				'label'        => __( 'Administrators always see it', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Handy while building. Turn it off to test the rules while logged in as admin.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		$element->add_control(
			'imagint_cv_note',
			array(
				'type'            => $manager::RAW_HTML,
				'raw'             => esc_html__( 'The editor always shows everything. Check the real result on the live page (use a private window to test guests). URL parameter, cookie, cart, device, browser, country, visit and traffic source rules stop page caching for that page; date and time rules take effect when your cache refreshes. Administrators can test on the live page with ?imagint_device=mobile, ?imagint_browser=safari, ?imagint_country=SG or ?imagint_visit=returning.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $on,
			)
		);

		$element->end_controls_section();
	}

	/* ------------------------------------------------------------------
	 * Frontend: decide whether to print
	 * ---------------------------------------------------------------- */

	private function is_editor() {
		$plugin = \Elementor\Plugin::$instance;

		if ( $plugin->editor && $plugin->editor->is_edit_mode() ) {
			return true;
		}
		if ( $plugin->preview && $plugin->preview->is_preview_mode() ) {
			return true;
		}
		// Editor requests that render a widget through AJAX.
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'elementor_ajax' === $_REQUEST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return true;
		}

		return false;
	}

	public function mark_dynamic( $is_dynamic, $raw_data, $element = null ) {
		if ( $is_dynamic ) {
			return true;
		}

		if ( is_array( $raw_data ) && isset( $raw_data['settings']['imagint_cv_enable'] ) && 'yes' === $raw_data['settings']['imagint_cv_enable'] ) {
			return true;
		}

		return $is_dynamic;
	}

	public function should_render( $should_render, $element ) {
		if ( ! $should_render ) {
			return $should_render;
		}

		if ( 'yes' !== $element->get_settings( 'imagint_cv_enable' ) ) {
			return $should_render;
		}

		$rules = $element->get_settings( 'imagint_cv_rules' );
		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return $should_render;
		}

		if ( $this->is_editor() ) {
			return $should_render;
		}

		if ( 'yes' === $element->get_settings( 'imagint_cv_admin_bypass' ) && current_user_can( 'manage_options' ) ) {
			return $should_render;
		}

		$results = array();
		foreach ( $rules as $rule ) {
			$result = (bool) $this->evaluate_rule( $rule );
			if ( ! empty( $rule['invert'] ) && 'yes' === $rule['invert'] ) {
				$result = ! $result;
			}
			$results[] = $result;
		}

		if ( 'any' === $element->get_settings( 'imagint_cv_match' ) ) {
			$matched = in_array( true, $results, true );
		} else {
			$matched = ! in_array( false, $results, true );
		}

		if ( 'hide' === $element->get_settings( 'imagint_cv_action' ) ) {
			return ! $matched;
		}

		return $matched;
	}

	/* ------------------------------------------------------------------
	 * Rule evaluation
	 * ---------------------------------------------------------------- */

	private function evaluate_rule( $rule ) {
		$type = isset( $rule['rule_type'] ) ? $rule['rule_type'] : '';

		switch ( $type ) {
			case 'login':
				$logged_in = is_user_logged_in();
				return ( isset( $rule['login_state'] ) && 'logged_out' === $rule['login_state'] ) ? ! $logged_in : $logged_in;

			case 'role':
				return $this->rule_role( $rule );

			case 'date_range':
				return $this->rule_date_range( $rule );

			case 'weekday':
				$days = ! empty( $rule['weekdays'] ) ? array_map( 'strval', (array) $rule['weekdays'] ) : array();
				return in_array( $this->now()->format( 'N' ), $days, true );

			case 'time_of_day':
				return $this->rule_time_of_day( $rule );

			case 'url_param':
				$this->no_cache();
				return $this->rule_request_value( $_GET, $rule ); // phpcs:ignore WordPress.Security.NonceVerification

			case 'cookie':
				$this->no_cache();
				return $this->rule_request_value( $_COOKIE, $rule );

			case 'custom_field':
				return $this->rule_custom_field( $rule );

			case 'woo_cart':
				$this->no_cache();
				return $this->rule_woo_cart( $rule );

			// The page differs per visitor, so a page cache must not keep one version for everybody.
			case 'device':
				$this->no_cache();
				return $this->rule_device( $rule );

			case 'browser':
				$this->no_cache();
				return $this->rule_browser( $rule );

			case 'country':
				$this->no_cache();
				return $this->rule_country( $rule );

			case 'visit':
				$this->no_cache();
				$this->enable_tracking();
				return $this->rule_visit( $rule );

			case 'utm_source':
				$this->no_cache();
				$this->enable_tracking();
				return $this->rule_utm_source( $rule );
		}

		// Unknown rule: do not block the element.
		return true;
	}

	/* ------------------------------------------------------------------
	 * Device, browser and country
	 * ---------------------------------------------------------------- */

	/** The visitor's User-Agent, trimmed (it can be anything the client sends). */
	private function user_agent() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 512 ) : '';
	}

	/**
	 * Lets an administrator test a rule on the live page: ?imagint_device=mobile, ?imagint_browser=safari,
	 * ?imagint_country=SG. Returns the value when it is allowed, otherwise ''. Visitors cannot use it.
	 */
	private function admin_override( $param, array $allowed ) {
		if ( ! isset( $_GET[ $param ] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only changes what an administrator sees.
			return '';
		}
		$value = strtolower( sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $value, $allowed, true ) ? $value : '';
	}

	/** desktop, tablet or mobile. */
	private function visitor_device() {
		$test = $this->admin_override( 'imagint_device', array_keys( $this->device_options() ) );
		if ( '' !== $test ) {
			return $test;
		}

		$ua = $this->user_agent();

		// Tablets first: an Android tablet has no "Mobile" in its User-Agent, an iPad says iPad.
		if ( preg_match( '/iPad|Tablet|PlayBook|Kindle|Silk\/|Nexus (7|9|10)|SM-T\d|(Android)(?!.*Mobile)/i', $ua ) ) {
			return 'tablet';
		}

		if ( preg_match( '/Mobi|iPhone|iPod|Android|Windows Phone|IEMobile|BlackBerry|Opera Mini|webOS/i', $ua ) ) {
			return 'mobile';
		}

		// Browsers that send the "mobile" client hint (Chrome and others) even with a desktop-looking User-Agent.
		if ( isset( $_SERVER['HTTP_SEC_CH_UA_MOBILE'] ) && '?1' === trim( (string) $_SERVER['HTTP_SEC_CH_UA_MOBILE'] ) ) {
			return 'mobile';
		}

		return 'desktop';
	}

	private function rule_device( $rule ) {
		$devices = ! empty( $rule['devices'] ) ? (array) $rule['devices'] : array();
		if ( empty( $devices ) ) {
			return false;
		}
		return in_array( $this->visitor_device(), $devices, true );
	}

	/** chrome, safari, firefox, edge, opera, samsung, ie or other. */
	private function visitor_browser() {
		$test = $this->admin_override( 'imagint_browser', array_keys( $this->browser_options() ) );
		if ( '' !== $test ) {
			return $test;
		}

		$ua = $this->user_agent();

		// Order matters: Edge, Opera and Samsung Internet all say Chrome too, and Chrome says Safari.
		if ( preg_match( '/Edg(e|A|iOS)?\//i', $ua ) ) {
			return 'edge';
		}
		if ( preg_match( '/OPR\/|Opera|OPiOS/i', $ua ) ) {
			return 'opera';
		}
		if ( preg_match( '/SamsungBrowser/i', $ua ) ) {
			return 'samsung';
		}
		if ( preg_match( '/Firefox\/|FxiOS/i', $ua ) ) {
			return 'firefox';
		}
		if ( preg_match( '/MSIE |Trident\//i', $ua ) ) {
			return 'ie';
		}
		if ( preg_match( '/Chrome\/|CriOS/i', $ua ) ) {
			return 'chrome';
		}
		if ( preg_match( '/Safari\//i', $ua ) ) {
			return 'safari';
		}

		return 'other';
	}

	private function rule_browser( $rule ) {
		$browsers = ! empty( $rule['browsers'] ) ? (array) $rule['browsers'] : array();
		if ( empty( $browsers ) ) {
			return false;
		}
		return in_array( $this->visitor_browser(), $browsers, true );
	}

	/** Two-letter country code of the visitor, or '' when it cannot be told. */
	private function visitor_country() {
		$allowed = array();
		foreach ( array_keys( $this->country_options() ) as $iso ) {
			$allowed[] = strtolower( $iso );
		}
		$test = $this->admin_override( 'imagint_country', $allowed );
		if ( '' !== $test ) {
			return strtoupper( $test );
		}

		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}

		$code = '';

		// Headers that a CDN or host adds. Cloudflare says XX for unknown and T1 for Tor.
		$headers = array(
			'HTTP_CF_IPCOUNTRY',
			'HTTP_CLOUDFRONT_VIEWER_COUNTRY',
			'HTTP_X_VERCEL_IP_COUNTRY',
			'HTTP_X_APPENGINE_COUNTRY',
			'HTTP_X_COUNTRY_CODE',
			'HTTP_X_GEOIP_COUNTRY',
			'HTTP_GEOIP_COUNTRY_CODE',
			'GEOIP_COUNTRY_CODE',
		);
		foreach ( $headers as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}
			$value = strtoupper( substr( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ), 0, 2 ) );
			if ( preg_match( '/^[A-Z]{2}$/', $value ) && ! in_array( $value, array( 'XX', 'T1', 'ZZ' ), true ) ) {
				$code = $value;
				break;
			}
		}

		// WooCommerce's own lookup (its MaxMind database), without calling an outside service.
		if ( '' === $code && class_exists( 'WC_Geolocation' ) && method_exists( 'WC_Geolocation', 'geolocate_ip' ) ) {
			try {
				$geo = WC_Geolocation::geolocate_ip( '', false, false );
				if ( is_array( $geo ) && ! empty( $geo['country'] ) ) {
					$code = strtoupper( substr( (string) $geo['country'], 0, 2 ) );
				}
			} catch ( \Throwable $e ) {
				$code = '';
			}
		}

		/**
		 * Lets a site plug in its own geolocation.
		 *
		 * @param string $code Two-letter country code found so far, or ''.
		 */
		$code = apply_filters( 'imagint_visitor_country', $code );
		$code = is_string( $code ) ? strtoupper( substr( trim( $code ), 0, 2 ) ) : '';

		$cached = preg_match( '/^[A-Z]{2}$/', $code ) ? $code : '';
		return $cached;
	}

	private function rule_country( $rule ) {
		$countries = ! empty( $rule['countries'] ) ? array_map( 'strtoupper', array_map( 'strval', (array) $rule['countries'] ) ) : array();
		if ( empty( $countries ) ) {
			return false;
		}

		$visitor = $this->visitor_country();
		if ( '' === $visitor ) {
			return isset( $rule['country_unknown'] ) && 'match' === $rule['country_unknown'];
		}

		return in_array( $visitor, $countries, true );
	}

	private function rule_visit( $rule ) {
		$state = $this->admin_override( 'imagint_visit', array( 'first', 'returning' ) );
		if ( '' === $state ) {
			// imagint_new lives only as long as the first visit does.
			$state = isset( $_COOKIE['imagint_seen'] ) && ! isset( $_COOKIE['imagint_new'] ) ? 'returning' : 'first';
		}
		return ( isset( $rule['visit_state'] ) && 'returning' === $rule['visit_state'] ? 'returning' : 'first' ) === $state;
	}

	/** The source in the link comes first: the cookie is only written after this page has loaded. */
	private function rule_utm_source( $rule ) {
		$source = array();
		if ( ! empty( $_GET['utm_source'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$source['utm_source'] = $_GET['utm_source']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- only compared, never printed.
		} elseif ( ! empty( $_COOKIE['imagint_utm'] ) && ( ! isset( $rule['utm_memory'] ) || 'page' !== $rule['utm_memory'] ) ) {
			// The script stores the value as it appears in the link, still URL-encoded.
			$source['utm_source'] = urldecode( (string) $_COOKIE['imagint_utm'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared, never printed.
		}

		$rule['param_key'] = 'utm_source';
		return $this->rule_request_value( $source, $rule );
	}

	private function no_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	private function now() {
		if ( function_exists( 'wp_timezone' ) ) {
			$tz = wp_timezone();
		} else {
			$name = get_option( 'timezone_string' );
			$tz   = new DateTimeZone( $name ? $name : 'UTC' );
		}

		return new DateTimeImmutable( 'now', $tz );
	}

	private function rule_role( $rule ) {
		$roles = ! empty( $rule['roles'] ) ? (array) $rule['roles'] : array();
		if ( empty( $roles ) ) {
			return false;
		}

		if ( ! is_user_logged_in() ) {
			return in_array( 'guest', $roles, true );
		}

		$user = wp_get_current_user();
		return (bool) array_intersect( (array) $user->roles, $roles );
	}

	private function parse_datetime( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value ) {
			return null;
		}

		try {
			return new DateTimeImmutable( $value, $this->now()->getTimezone() );
		} catch ( Exception $e ) {
			return null;
		}
	}

	private function rule_date_range( $rule ) {
		$now  = $this->now();
		$from = $this->parse_datetime( isset( $rule['date_from'] ) ? $rule['date_from'] : '' );
		$to   = $this->parse_datetime( isset( $rule['date_to'] ) ? $rule['date_to'] : '' );

		if ( $from && $now < $from ) {
			return false;
		}
		if ( $to && $now > $to ) {
			return false;
		}

		return true;
	}

	/**
	 * "09:00", "9:00", "9:00 PM" => minutes since midnight, or null.
	 */
	private function parse_minutes( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value || ! preg_match( '/^(\d{1,2}):(\d{2})\s*([ap]m)?$/i', $value, $m ) ) {
			return null;
		}

		$hours   = (int) $m[1];
		$minutes = (int) $m[2];

		if ( ! empty( $m[3] ) ) {
			$pm = 'pm' === strtolower( $m[3] );
			if ( $hours < 1 || $hours > 12 ) {
				return null;
			}
			$hours = ( $hours % 12 ) + ( $pm ? 12 : 0 );
		}

		if ( $hours > 24 || $minutes > 59 ) {
			return null;
		}

		return ( $hours * 60 ) + $minutes;
	}

	private function rule_time_of_day( $rule ) {
		$from = $this->parse_minutes( isset( $rule['time_from'] ) ? $rule['time_from'] : '' );
		$to   = $this->parse_minutes( isset( $rule['time_to'] ) ? $rule['time_to'] : '' );

		if ( null === $from ) {
			$from = 0;
		}
		if ( null === $to ) {
			$to = 24 * 60;
		}

		$now    = $this->now();
		$minute = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );

		if ( $from === $to ) {
			return true;
		}
		if ( $from < $to ) {
			return $minute >= $from && $minute < $to;
		}

		// Overnight range, e.g. 22:00 to 06:00.
		return $minute >= $from || $minute < $to;
	}

	/**
	 * URL parameter and cookie rules.
	 */
	private function rule_request_value( $source, $rule ) {
		$key = isset( $rule['param_key'] ) ? trim( (string) $rule['param_key'] ) : '';
		if ( '' === $key ) {
			return false;
		}

		$exists = isset( $source[ $key ] );
		$op     = isset( $rule['param_operator'] ) ? $rule['param_operator'] : 'exists';

		if ( 'exists' === $op ) {
			return $exists;
		}
		if ( 'not_exists' === $op ) {
			return ! $exists;
		}

		$values = $exists ? $this->flatten( wp_unslash( $source[ $key ] ) ) : array();

		return $this->compare( $values, $op, isset( $rule['param_value'] ) ? (string) $rule['param_value'] : '' );
	}

	private function rule_custom_field( $rule ) {
		$key = isset( $rule['cf_key'] ) ? trim( (string) $rule['cf_key'] ) : '';
		if ( '' === $key ) {
			return false;
		}

		$value  = $this->get_field_value( $key, isset( $rule['cf_source'] ) ? $rule['cf_source'] : 'post', isset( $rule['cf_post_id'] ) ? $rule['cf_post_id'] : 0 );
		$values = $this->flatten( $value );
		$op     = isset( $rule['cf_operator'] ) ? $rule['cf_operator'] : 'not_empty';

		switch ( $op ) {
			case 'not_empty':
				return ! $this->is_empty_value( $value );
			case 'empty':
				return $this->is_empty_value( $value );
			case 'true':
				return $this->is_truthy( $values );
			case 'false':
				return ! $this->is_truthy( $values );
		}

		return $this->compare( $values, $op, isset( $rule['cf_value'] ) ? (string) $rule['cf_value'] : '' );
	}

	private function get_field_value( $key, $source, $post_id ) {
		$has_acf = function_exists( 'get_field' );

		switch ( $source ) {
			case 'user':
				$user_id = get_current_user_id();
				if ( ! $user_id ) {
					return null;
				}
				return $has_acf ? get_field( $key, 'user_' . $user_id ) : get_user_meta( $user_id, $key, true );

			case 'option':
				return $has_acf ? get_field( $key, 'option' ) : get_option( $key );

			case 'post_id':
				$id = absint( $post_id );
				break;

			default:
				$id = get_the_ID();
				if ( ! $id ) {
					$id = get_queried_object_id();
				}
		}

		if ( empty( $id ) ) {
			return null;
		}

		return $has_acf ? get_field( $key, $id ) : get_post_meta( $id, $key, true );
	}

	private function rule_woo_cart( $rule ) {
		$has_items = false;

		if ( function_exists( 'WC' ) && WC() && ! empty( WC()->cart ) ) {
			$has_items = ! WC()->cart->is_empty();
		}

		return ( isset( $rule['woo_state'] ) && 'empty' === $rule['woo_state'] ) ? ! $has_items : $has_items;
	}

	/* ------------------------------------------------------------------
	 * Value helpers
	 * ---------------------------------------------------------------- */

	/**
	 * Turns any value (string, number, bool, array, WP_Post, WP_Term,
	 * WP_User) into a flat list of strings to compare against.
	 */
	private function flatten( $value ) {
		if ( null === $value ) {
			return array();
		}
		if ( is_bool( $value ) ) {
			return array( $value ? '1' : '0' );
		}
		if ( is_scalar( $value ) ) {
			return array( (string) $value );
		}
		if ( $value instanceof WP_Post ) {
			return array( (string) $value->ID );
		}
		if ( $value instanceof WP_Term ) {
			return array( (string) $value->term_id, (string) $value->name );
		}
		if ( $value instanceof WP_User ) {
			return array( (string) $value->ID );
		}
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $item ) {
				$out = array_merge( $out, $this->flatten( $item ) );
			}
			return $out;
		}

		return array();
	}

	private function is_empty_value( $value ) {
		if ( null === $value || false === $value || '' === $value ) {
			return true;
		}
		if ( is_string( $value ) && '' === trim( $value ) ) {
			return true;
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! $this->is_empty_value( $item ) ) {
					return false;
				}
			}
			return true;
		}

		return false;
	}

	private function is_truthy( array $values ) {
		foreach ( $values as $v ) {
			if ( in_array( strtolower( trim( $v ) ), array( '1', 'true', 'yes', 'on' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	private function compare( array $values, $op, $expected ) {
		$expected = trim( $expected );

		switch ( $op ) {
			case 'equals':
				return $this->equals_any( $values, $expected );
			case 'not_equals':
				return ! $this->equals_any( $values, $expected );
			case 'contains':
				return $this->contains_any( $values, $expected );
			case 'not_contains':
				return ! $this->contains_any( $values, $expected );
			case 'gt':
			case 'lt':
				$first = reset( $values );
				if ( false === $first || ! is_numeric( $first ) || ! is_numeric( $expected ) ) {
					return false;
				}
				return 'gt' === $op ? ( (float) $first > (float) $expected ) : ( (float) $first < (float) $expected );
		}

		return false;
	}

	private function equals_any( array $values, $expected ) {
		$wanted = array_filter( array_map( 'trim', explode( ',', $expected ) ), 'strlen' );

		foreach ( $values as $v ) {
			foreach ( $wanted as $w ) {
				if ( 0 === strcasecmp( trim( $v ), $w ) ) {
					return true;
				}
			}
		}

		return false;
	}

	private function contains_any( array $values, $expected ) {
		if ( '' === $expected ) {
			return false;
		}

		foreach ( $values as $v ) {
			if ( false !== stripos( $v, $expected ) ) {
				return true;
			}
		}

		return false;
	}
}

new Imagint_Extend_Conditional_Visibility();
