<?php
/**
 * Author Box Widget
 *
 * Who wrote this: picture, name, bio, links and a button to all their posts.
 * Follows the author of the current post (Single templates and Loop Items), a
 * chosen user, or details typed by hand.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Author_Box_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_author_box';
	}

	public function get_title() {
		return __( 'Author Box', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_keywords() {
		return array( 'author', 'box', 'bio', 'writer', 'profile', 'avatar', 'post', 'blog' );
	}

	public function get_style_depends(): array {
		return array( 'author-box-style' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_author', array( 'label' => __( 'Author', 'elementor-addon' ) ) );

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => array(
					'post'   => __( 'Author of the current post', 'elementor-addon' ),
					'user'   => __( 'A chosen user', 'elementor-addon' ),
					'custom' => __( 'Details typed here', 'elementor-addon' ),
				),
			)
		);
		$users = array();
		if ( is_admin() ) {
			foreach ( get_users( array( 'capability' => 'edit_posts', 'number' => 200, 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
				$users[ $u->ID ] = $u->display_name;
			}
		}
		$this->add_control(
			'user_id',
			array(
				'label'       => __( 'User', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $users,
				'label_block' => true,
				'condition'   => array( 'source' => 'user' ),
			)
		);
		$custom = array(
			'custom_name' => array( __( 'Name', 'elementor-addon' ), Controls_Manager::TEXT, __( 'Author name', 'elementor-addon' ) ),
			'custom_bio'  => array( __( 'Bio', 'elementor-addon' ), Controls_Manager::TEXTAREA, __( 'A short introduction.', 'elementor-addon' ) ),
		);
		foreach ( $custom as $id => $info ) {
			$this->add_control(
				$id,
				array(
					'label'     => $info[0],
					'type'      => $info[1],
					'default'   => $info[2],
					'dynamic'   => array( 'active' => true ),
					'condition' => array( 'source' => 'custom' ),
				)
			);
		}
		$this->add_control(
			'custom_url',
			array(
				'label'     => __( 'Name / Button Link', 'elementor-addon' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'custom' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'       => __( 'Picture', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Leave empty to use the profile picture (Gravatar) of the user.', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'role',
			array(
				'label'       => __( 'Job Title (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_display', array( 'label' => __( 'Display', 'elementor-addon' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Picture Position', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'left',
				'options'      => array(
					'left'  => __( 'Left', 'elementor-addon' ),
					'right' => __( 'Right', 'elementor-addon' ),
					'top'   => __( 'Top (centered)', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-ab-layout-',
			)
		);
		foreach ( array(
			'show_image'  => __( 'Picture', 'elementor-addon' ),
			'show_bio'    => __( 'Bio', 'elementor-addon' ),
			'show_button' => __( 'All Posts Button', 'elementor-addon' ),
		) as $id => $label ) {
			$this->add_control(
				$id,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'View all posts', 'elementor-addon' ),
				'condition' => array( 'show_button' => 'yes' ),
			)
		);
		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'div', 'p' => 'p' ),
			)
		);
		$r = new Repeater();
		$r->add_control( 'icon', array( 'label' => __( 'Icon', 'elementor-addon' ), 'type' => Controls_Manager::ICONS, 'default' => array( 'value' => 'fas fa-link', 'library' => 'fa-solid' ) ) );
		$r->add_control( 'label', array( 'label' => __( 'Name', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Website', 'elementor-addon' ) ) );
		$r->add_control( 'link', array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => Controls_Manager::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->add_control(
			'links',
			array(
				'label'       => __( 'Social Links', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ label }}}',
				'description' => __( 'These are the same for every author, so use them with a chosen user or typed details.', 'elementor-addon' ),
				'condition'   => array( 'source!' => 'post' ),
			)
		);
		$this->add_control(
			'show_website',
			array(
				'label'        => __( 'Website From the User Profile', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'source!' => 'custom' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_schema', array( 'label' => __( 'Search Engines (Person Schema)', 'elementor-addon' ) ) );
		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add Person Structured Data', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Tells search engines who wrote this: name, job title, picture, bio, author page and links. Only what is shown in the box is used. Leave it off if an SEO plugin already prints the author.', 'elementor-addon' ),
			)
		);
		$this->end_controls_section();

		$this->register_preview_post_section();

		$this->start_controls_section( 'style_box', array( 'label' => __( 'Box', 'elementor-addon' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'box_bg', array( 'label' => __( 'Background', 'elementor-addon' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .imagint-ab' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-ab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'box_border', 'selector' => '{{WRAPPER}} .imagint-ab' ) );
		$this->add_control( 'box_radius', array( 'label' => __( 'Corner Radius', 'elementor-addon' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 40 ) ), 'selectors' => array( '{{WRAPPER}} .imagint-ab' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'image_size', array( 'label' => __( 'Picture Size', 'elementor-addon' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 40, 'max' => 240 ) ), 'selectors' => array( '{{WRAPPER}} .imagint-ab__image' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'image_radius', array( 'label' => __( 'Picture Radius', 'elementor-addon' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'selectors' => array( '{{WRAPPER}} .imagint-ab__image' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_text', array( 'label' => __( 'Text and Button', 'elementor-addon' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$parts = array(
			'name' => __( 'Name', 'elementor-addon' ),
			'role' => __( 'Job Title', 'elementor-addon' ),
			'bio'  => __( 'Bio', 'elementor-addon' ),
		);
		foreach ( $parts as $key => $label ) {
			$selector = '{{WRAPPER}} .imagint-ab__' . $key . ( 'name' === $key ? ', {{WRAPPER}} .imagint-ab__name a' : '' );
			$this->add_control( $key . '_color', array( 'label' => sprintf( /* translators: %s: part name */ __( '%s Color', 'elementor-addon' ), $label ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $selector => 'color: {{VALUE}};' ) ) );
			$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $key . '_typo', 'label' => $label, 'selector' => '{{WRAPPER}} .imagint-ab__' . $key ) );
		}
		$this->add_control( 'link_color', array( 'label' => __( 'Icon Color', 'elementor-addon' ), 'type' => Controls_Manager::COLOR, 'separator' => 'before', 'selectors' => array( '{{WRAPPER}} .imagint-ab__links a' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'button_color', array( 'label' => __( 'Button Text Color', 'elementor-addon' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} a.imagint-ab__button' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'button_bg', array( 'label' => __( 'Button Background', 'elementor-addon' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} a.imagint-ab__button' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$user = null;

		if ( 'custom' !== $s['source'] ) {
			$id = 0;
			if ( 'user' === $s['source'] ) {
				$id = absint( $s['user_id'] );
			} else {
				$post = $this->resolve_post( $s );
				$id   = $post ? (int) $post->post_author : 0;
			}
			$user = $id ? get_userdata( $id ) : false;
			if ( ! $user ) {
				$this->context_notice( __( 'Author Box: no author to show. Choose a user or publish a post.', 'elementor-addon' ) );
				return;
			}
		}

		if ( $user ) {
			$name    = $user->display_name;
			$bio     = get_the_author_meta( 'description', $user->ID );
			$archive = get_author_posts_url( $user->ID );
			$website = 'yes' === $s['show_website'] ? $user->user_url : '';
		} else {
			$name    = $s['custom_name'];
			$bio     = $s['custom_bio'];
			$archive = isset( $s['custom_url']['url'] ) ? $s['custom_url']['url'] : '';
			$website = '';
		}

		$image = ! empty( $s['image']['url'] ) ? $s['image']['url'] : '';
		if ( '' === $image && $user ) {
			$image = get_avatar_url( $user->ID, array( 'size' => 320 ) );
		}

		if ( $archive ) {
			if ( ! $user ) {
				$this->add_link_attributes( 'archive', $s['custom_url'] );
			} else {
				$this->add_render_attribute( 'archive', 'href', esc_url( $archive ) );
			}
		}

		$tag   = in_array( $s['name_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div', 'p' ), true ) ? $s['name_tag'] : 'h3';
		$links = 'post' !== $s['source'] ? (array) $s['links'] : array();
		?>
		<div class="imagint-ab">
			<?php if ( 'yes' === $s['show_image'] && $image ) : ?>
				<img class="imagint-ab__image" src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy">
			<?php endif; ?>
			<div class="imagint-ab__body">
				<<?php echo esc_attr( $tag ); ?> class="imagint-ab__name">
					<?php if ( $archive ) : ?>
						<a <?php $this->print_render_attribute_string( 'archive' ); ?>><?php echo esc_html( $name ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $name ); ?>
					<?php endif; ?>
				</<?php echo esc_attr( $tag ); ?>>
				<?php if ( '' !== trim( (string) $s['role'] ) ) : ?>
					<div class="imagint-ab__role"><?php echo esc_html( $s['role'] ); ?></div>
				<?php endif; ?>
				<?php if ( 'yes' === $s['show_bio'] && '' !== trim( (string) $bio ) ) : ?>
					<div class="imagint-ab__bio"><?php echo wp_kses_post( wpautop( $bio ) ); ?></div>
				<?php endif; ?>
				<?php if ( $website || $links ) : ?>
					<ul class="imagint-ab__links">
						<?php if ( $website ) : ?>
							<li><a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Website', 'elementor-addon' ); ?></a></li>
						<?php endif; ?>
						<?php foreach ( $links as $i => $link ) : ?>
							<?php
							if ( empty( $link['link']['url'] ) ) {
								continue;
							}
							$key = 'link' . $i;
							$this->add_link_attributes( $key, $link['link'] );
							$this->add_render_attribute( $key, 'aria-label', $link['label'] );
							?>
							<li><a <?php $this->print_render_attribute_string( $key ); ?>>
								<?php
								if ( ! empty( $link['icon']['value'] ) ) {
									Icons_Manager::render_icon( $link['icon'], array( 'aria-hidden' => 'true' ) );
								} else {
									echo esc_html( $link['label'] );
								}
								?>
							</a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( 'yes' === $s['show_button'] && $archive && '' !== $s['button_text'] ) : ?>
					<a class="imagint-ab__button" <?php $this->print_render_attribute_string( 'archive' ); ?>><?php echo esc_html( $s['button_text'] ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		if ( isset( $s['schema'] ) && 'yes' === $s['schema'] && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$same = array();
			if ( $website ) {
				$same[] = $website;
			}
			foreach ( $links as $link ) {
				if ( ! empty( $link['link']['url'] ) ) {
					$same[] = $link['link']['url'];
				}
			}

			// Only what the box shows: no picture or bio in the data when they are switched off.
			Imagint_Person_Schema::render(
				array(
					'name'        => $name,
					'job_title'   => $s['role'],
					'description' => 'yes' === $s['show_bio'] ? $bio : '',
					'image'       => 'yes' === $s['show_image'] ? $image : '',
					'url'         => $archive,
					'links'       => $same,
				)
			);
		}
	}
}
