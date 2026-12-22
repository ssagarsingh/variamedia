<?php
/**
 * VariaMedia Elementor Gallery Widget.
 *
 * Provides a native Elementor widget usable in Elementor Free/Pro templates
 * and as a safe fallback when third-party galleries conflict.
 *
 * @package VariaMedia\Integrations\Elementor
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations\Elementor;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Self-contained WooCommerce variation gallery & video widget for Elementor.
 */
final class VariaMediaGalleryWidget extends \Elementor\Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'variamedia_product_gallery';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'VariaMedia Product Gallery', 'variamedia' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-product-images';
	}

	/**
	 * Widget categories.
	 *
	 * @return array<int, string>
	 */
	public function get_categories(): array {
		return array( 'woocommerce-elements-single', 'general' );
	}

	/**
	 * Script dependencies.
	 *
	 * @return array<int, string>
	 */
	public function get_script_depends(): array {
		return array( 'variamedia-media-engine', 'variamedia-adapter-widget' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array<int, string>
	 */
	public function get_style_depends(): array {
		return array( 'variamedia-frontend' );
	}

	/**
	 * Register widget controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'variamedia_section_content',
			array(
				'label' => __( 'Gallery Settings', 'variamedia' ),
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID (optional)', 'variamedia' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 0,
				'description' => __( 'Leave 0 to automatically detect the current WooCommerce product.', 'variamedia' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget markup.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings   = $this->get_settings_for_display();
		$product_id = isset( $settings['product_id'] ) ? absint( $settings['product_id'] ) : 0;

		if ( 0 === $product_id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$product_id = $product->get_id();
			} else {
				$product_id = (int) get_the_ID();
			}
		}

		$wc_product = $product_id > 0 ? wc_get_product( $product_id ) : null;
		if ( ! $wc_product instanceof \WC_Product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'VariaMedia Gallery: Select or preview a WooCommerce product to display media.', 'variamedia' ) . '</p>';
			}
			return;
		}

		$variamedia_product = $wc_product;
		$variamedia_media   = variamedia()->media_manager()->get_product_default_media( $wc_product );
		$template           = VARIAMEDIA_PATH . 'templates/gallery.php';

		if ( is_readable( $template ) ) {
			include $template;
		}
	}
}
