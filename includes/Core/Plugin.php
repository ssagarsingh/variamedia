<?php
/**
 * Main plugin coordinator.
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

use VariaMedia\Admin\Diagnostics;
use VariaMedia\Admin\SettingsPage;
use VariaMedia\Admin\VariationFields;
use VariaMedia\Api\RestController;
use VariaMedia\Frontend\Assets;
use VariaMedia\Frontend\Shortcode;
use VariaMedia\Frontend\VariationPayloadFilter;
use VariaMedia\Integrations\AdapterRegistry;
use VariaMedia\Integrations\BlockGalleryAdapter;
use VariaMedia\Integrations\BlocksyAdapter;
use VariaMedia\Integrations\ClassicGalleryAdapter;
use VariaMedia\Integrations\DiviAdapter;
use VariaMedia\Integrations\ElementorProAdapter;
use VariaMedia\Integrations\ElementorWidgetAdapter;
use VariaMedia\Integrations\JetProductGalleryAdapter;
use VariaMedia\Media\MediaManager;
use VariaMedia\Media\MediaRepository;
use VariaMedia\Media\PayloadBuilder;
use VariaMedia\Media\VideoProvider;
use VariaMedia\Media\VideoValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Central service container and hook bootstrapper for VariaMedia.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether init() has already executed.
	 *
	 * @var bool
	 */
	private $initialized = false;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Video validator service.
	 *
	 * @var VideoValidator
	 */
	private $video_validator;

	/**
	 * Video provider service.
	 *
	 * @var VideoProvider
	 */
	private $video_provider;

	/**
	 * Media repository service.
	 *
	 * @var MediaRepository
	 */
	private $media_repository;

	/**
	 * Media manager service.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Payload builder service.
	 *
	 * @var PayloadBuilder
	 */
	private $payload_builder;

	/**
	 * Adapter registry service.
	 *
	 * @var AdapterRegistry
	 */
	private $adapter_registry;

	/**
	 * Return singleton plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Construct core services without side effects.
	 */
	private function __construct() {
		$this->settings         = new Settings();
		$this->video_validator  = new VideoValidator();
		$this->video_provider   = new VideoProvider( $this->settings );
		$this->media_repository = new MediaRepository( $this->video_validator );
		$this->media_manager    = new MediaManager( $this->media_repository, $this->video_provider, $this->settings );
		$this->payload_builder  = new PayloadBuilder( $this->media_manager, $this->settings );
		$this->adapter_registry = new AdapterRegistry( $this->settings );
	}

	/**
	 * Initialize hooks, adapters, admin, frontend, and REST API.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}
		$this->initialized = true;

		load_plugin_textdomain( 'variamedia', false, dirname( VARIAMEDIA_BASENAME ) . '/languages' );

		Migration::maybe_migrate();
		$this->register_adapters();

		// Admin hooks.
		if ( is_admin() ) {
			( new VariationFields( $this->media_repository, $this->media_manager, $this->video_validator ) )->register();
			( new SettingsPage( $this->settings, $this->adapter_registry ) )->register();
			( new Diagnostics( $this->settings, $this->adapter_registry ) )->register();
		}

		// Frontend & payload hooks (also run during wc_ajax / AJAX variation fetches).
		if ( $this->settings->get( 'enable_frontend', true ) ) {
			( new VariationPayloadFilter( $this->payload_builder ) )->register();
			( new Assets( $this->settings, $this->adapter_registry, $this->media_manager ) )->register();
			( new Shortcode( $this->media_manager, $this->adapter_registry ) )->register();
		}

		// Register Elementor widget when Elementor loads.
		add_action( 'elementor/widgets/register', array( $this->adapter_registry, 'register_elementor_widget' ) );

		// REST API hooks.
		if ( $this->settings->get( 'enable_rest_api', true ) ) {
			( new RestController( $this->media_manager, $this->media_repository, $this->video_validator, $this->payload_builder ) )->register();
		}
	}

	/**
	 * Register built-in gallery adapters.
	 *
	 * @return void
	 */
	private function register_adapters(): void {
		$this->adapter_registry->register( new ClassicGalleryAdapter( $this->settings ) );
		$this->adapter_registry->register( new ElementorProAdapter( $this->settings ) );
		$this->adapter_registry->register( new ElementorWidgetAdapter( $this->settings ) );
		$this->adapter_registry->register( new BlockGalleryAdapter( $this->settings ) );
		$this->adapter_registry->register( new JetProductGalleryAdapter( $this->settings ) );
		$this->adapter_registry->register( new BlocksyAdapter( $this->settings ) );
		$this->adapter_registry->register( new DiviAdapter( $this->settings ) );

		/**
		 * Allow third-party extensions to register additional gallery adapters.
		 *
		 * @param AdapterRegistry $registry Adapter registry instance.
		 */
		do_action( 'variamedia_register_adapters', $this->adapter_registry );
	}

	/**
	 * Access settings service.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Access media manager service.
	 *
	 * @return MediaManager
	 */
	public function media_manager(): MediaManager {
		return $this->media_manager;
	}

	/**
	 * Access media repository service.
	 *
	 * @return MediaRepository
	 */
	public function media_repository(): MediaRepository {
		return $this->media_repository;
	}

	/**
	 * Access payload builder service.
	 *
	 * @return PayloadBuilder
	 */
	public function payload_builder(): PayloadBuilder {
		return $this->payload_builder;
	}

	/**
	 * Access adapter registry service.
	 *
	 * @return AdapterRegistry
	 */
	public function adapter_registry(): AdapterRegistry {
		return $this->adapter_registry;
	}
}
