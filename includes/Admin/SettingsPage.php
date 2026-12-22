<?php
/**
 * VariaMedia WooCommerce admin settings page.
 *
 * @package VariaMedia\Admin
 */

declare( strict_types=1 );

namespace VariaMedia\Admin;

use VariaMedia\Core\Settings;
use VariaMedia\Integrations\AdapterRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the VariaMedia settings page under WooCommerce.
 */
final class SettingsPage {

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	public const PAGE_SLUG = 'variamedia-settings';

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
	 * Register admin menu and settings API hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add submenu under WooCommerce.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'VariaMedia Settings', 'variamedia' ),
			__( 'VariaMedia', 'variamedia' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings via WordPress Settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'variamedia_settings_group',
			Settings::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);
	}

	/**
	 * Render settings page markup.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'variamedia' ) );
		}

		$values   = $this->settings->all();
		$adapters = $this->registry->all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'VariaMedia – Variation Gallery & Video Settings', 'variamedia' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'variamedia_settings_group' ); ?>

				<h2><?php esc_html_e( 'General & Playback', 'variamedia' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable Frontend Engine', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[enable_frontend]" value="1" <?php checked( ! empty( $values['enable_frontend'] ) ); ?> />
								<?php esc_html_e( 'Enable VariaMedia variation gallery and video handling on product pages.', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="variamedia_empty_fallback"><?php esc_html_e( 'Empty Variation Fallback', 'variamedia' ); ?></label></th>
						<td>
							<select id="variamedia_empty_fallback" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[empty_variation_fallback]">
								<option value="parent" <?php selected( $values['empty_variation_fallback'], 'parent' ); ?>>
									<?php esc_html_e( 'Inherit parent product gallery', 'variamedia' ); ?>
								</option>
								<option value="keep" <?php selected( $values['empty_variation_fallback'], 'keep' ); ?>>
									<?php esc_html_e( 'Keep current gallery unchanged', 'variamedia' ); ?>
								</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Muted Autoplay', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[autoplay_muted]" value="1" <?php checked( ! empty( $values['autoplay_muted'] ) ); ?> />
								<?php esc_html_e( 'Allow per-video muted autoplay (videos never autoplay with sound).', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Reduced Motion', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[respect_reduced_motion]" value="1" <?php checked( ! empty( $values['respect_reduced_motion'] ) ); ?> />
								<?php esc_html_e( 'Disable autoplay automatically when user prefers reduced motion.', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Privacy-Enhanced YouTube', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[youtube_nocookie]" value="1" <?php checked( ! empty( $values['youtube_nocookie'] ) ); ?> />
								<?php esc_html_e( 'Use youtube-nocookie.com embeds (recommended).', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'REST API Endpoints', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[enable_rest_api]" value="1" <?php checked( ! empty( $values['enable_rest_api'] ) ); ?> />
								<?php esc_html_e( 'Expose variamedia/v1 REST endpoints for variation media.', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Gallery Adapters', 'variamedia' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Disable Third-Party Adapters', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[disable_third_party_adapters]" value="1" <?php checked( ! empty( $values['disable_third_party_adapters'] ) ); ?> />
								<?php esc_html_e( 'Only allow Classic WooCommerce and VariaMedia Widget adapters.', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Individual Adapters', 'variamedia' ); ?></th>
						<td>
							<?php foreach ( $adapters as $adapter ) : ?>
								<?php $id = $adapter->get_id(); ?>
								<label style="display:block;margin-bottom:6px;">
									<input
										type="checkbox"
										name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[enabled_adapters][<?php echo esc_attr( $id ); ?>]"
										value="1"
										<?php checked( ! empty( $values['enabled_adapters'][ $id ] ) ); ?>
									/>
									<strong><?php echo esc_html( $adapter->get_label() ); ?></strong>
									<span class="description">(<?php echo esc_html( $adapter->get_support_status() ); ?>)</span>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Diagnostics & Data Retention', 'variamedia' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Diagnostic Mode', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[diagnostic_mode]" value="1" <?php checked( ! empty( $values['diagnostic_mode'] ) ); ?> />
								<?php esc_html_e( 'Log adapter detection and fallback diagnostics to browser console for administrators.', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall Data Cleanup', 'variamedia' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $values['delete_data_on_uninstall'] ) ); ?> />
								<?php esc_html_e( 'Delete all VariaMedia settings and variation video metadata when deleting the plugin (WooCommerce images are never deleted).', 'variamedia' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<?php do_action( 'variamedia_settings_after_form' ); ?>
		</div>
		<?php
	}
}
