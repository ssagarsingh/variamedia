<?php
/**
 * Admin diagnostic report rendered on the VariaMedia settings screen.
 *
 * @package VariaMedia\Admin
 */

declare( strict_types=1 );

namespace VariaMedia\Admin;

use VariaMedia\Core\Settings;
use VariaMedia\Integrations\AdapterRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Surfaces WooCommerce, theme, builder, and adapter status to administrators.
 */
final class Diagnostics {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Adapter registry.
	 *
	 * @var AdapterRegistry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param Settings        $settings Settings service.
	 * @param AdapterRegistry $registry Adapter registry.
	 */
	public function __construct( Settings $settings, AdapterRegistry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Register diagnostic hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'variamedia_settings_after_form', array( $this, 'render_report' ) );
	}

	/**
	 * Render diagnostic table.
	 *
	 * @return void
	 */
	public function render_report(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$wc_version = defined( 'WC_VERSION' ) ? (string) WC_VERSION : __( 'Unknown', 'variamedia' );
		$theme      = wp_get_theme();
		$hpos       = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
			&& method_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class, 'custom_orders_table_usage_is_enabled' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		$wc_video_beta = 'yes' === get_option( 'wc_feature_product_gallery_videos_enabled', 'no' );
		?>
		<hr />
		<h2><?php esc_html_e( 'Environment Diagnostics', 'variamedia' ); ?></h2>
		<table class="widefat striped" style="max-width:760px;">
			<tbody>
				<tr>
					<td><strong><?php esc_html_e( 'VariaMedia Version', 'variamedia' ); ?></strong></td>
					<td><?php echo esc_html( VARIAMEDIA_VERSION ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'WordPress Version', 'variamedia' ); ?></strong></td>
					<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'WooCommerce Version', 'variamedia' ); ?></strong></td>
					<td><?php echo esc_html( $wc_version ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'PHP Version', 'variamedia' ); ?></strong></td>
					<td><?php echo esc_html( PHP_VERSION ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Active Theme', 'variamedia' ); ?></strong></td>
					<td><?php echo esc_html( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'HPOS Enabled', 'variamedia' ); ?></strong></td>
					<td><?php echo $hpos ? esc_html__( 'Yes (compatible)', 'variamedia' ) : esc_html__( 'No', 'variamedia' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'WC Product Gallery Videos (Beta)', 'variamedia' ); ?></strong></td>
					<td>
						<?php
						echo $wc_video_beta
							? esc_html__( 'Enabled — verify no duplicate video UI on single product pages.', 'variamedia' )
							: esc_html__( 'Disabled', 'variamedia' );
						?>
					</td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Diagnostic Mode', 'variamedia' ); ?></strong></td>
					<td><?php echo $this->settings->get( 'diagnostic_mode', false ) ? esc_html__( 'On', 'variamedia' ) : esc_html__( 'Off', 'variamedia' ); ?></td>
				</tr>
			</tbody>
		</table>
		<?php
	}
}
