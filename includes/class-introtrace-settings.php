<?php
/**
 * Settings screen: Settings > Introtrace.
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings.
 */
final class Introtrace_Settings {

	const OPTION = 'introtrace_settings';
	const GROUP  = 'introtrace';
	const PAGE   = 'introtrace';

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_content' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( INTROTRACE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => true,
			'org_id'  => '',
			'host'    => Introtrace_Validator::DEFAULT_HOST,
		);
	}

	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Registers the option with its sanitizer.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Validates submitted values. Invalid input keeps the previous value.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$current = self::get();
		$input   = is_array( $input ) ? $input : array();
		$output  = array(
			'enabled' => ! empty( $input['enabled'] ),
			'org_id'  => $current['org_id'],
			'host'    => $current['host'],
		);

		// A pasted script, tag or URL carries the ID and host. Read it before sanitizing, which strips script tags.
		$pasted = isset( $input['org_id'] ) ? Introtrace_Validator::extract_from_script( $input['org_id'] ) : null;
		if ( null !== $pasted ) {
			$input['org_id'] = $pasted['org_id'];
			$input['host']   = $pasted['host'];
		}

		$raw_org = isset( $input['org_id'] ) ? sanitize_text_field( $input['org_id'] ) : '';
		if ( '' === $raw_org ) {
			$output['org_id'] = '';
		} else {
			$org_id = Introtrace_Validator::normalize_org_id( $raw_org );
			if ( null === $org_id ) {
				add_settings_error(
					self::OPTION,
					'introtrace_org_id',
					__( 'That does not look like an Introtrace organization ID, so it was not saved. Copy the ID, or the whole script, from your Introtrace dashboard.', 'introtrace' )
				);
			} else {
				$output['org_id'] = $org_id;
			}
		}

		$raw_host = isset( $input['host'] ) ? sanitize_text_field( $input['host'] ) : '';
		$host     = Introtrace_Validator::normalize_host( $raw_host );
		if ( null === $host ) {
			add_settings_error(
				self::OPTION,
				'introtrace_host',
				__( 'That does not look like a valid hostname, so it was not saved. Use a name like stats.yoursite.com, or leave it empty for the default.', 'introtrace' )
			);
		} else {
			$output['host'] = $host;
		}

		return $output;
	}

	/**
	 * Adds the page under Settings.
	 */
	public static function add_page() {
		add_options_page(
			__( 'Introtrace', 'introtrace' ),
			__( 'Introtrace', 'introtrace' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'introtrace' ) . '</a>' );
		return $links;
	}

	/**
	 * Suggests privacy policy text for the site owner. Shown under Settings > Privacy.
	 */
	public static function add_privacy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$text  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Suggested wording. Review it and adjust it for your site.', 'introtrace' ) . '</p>';
		$text .= '<p>' . esc_html__( 'We use Introtrace to recover analytics requests that a visitor’s browser or ad blocker blocks. When a request to a supported analytics or marketing provider is blocked, it may be retried through Introtrace’s servers, which forward it to the provider. Introtrace also stores one random session ID in the visitor’s browser session storage and sends it, with our organization ID, when a visit starts. Introtrace does not set cookies. Your cookie banner and consent settings still decide what your tags send.', 'introtrace' ) . '</p>';
		$text .= '<p>' . sprintf(
			/* translators: 1: link to the Introtrace script page, 2: link to the Introtrace privacy policy. */
			esc_html__( 'More detail: %1$s and %2$s.', 'introtrace' ),
			'<a href="https://introtrace.net/what-the-script-does">' . esc_html__( 'what the script does', 'introtrace' ) . '</a>',
			'<a href="https://introtrace.net/privacy-policy">' . esc_html__( 'Introtrace privacy policy', 'introtrace' ) . '</a>'
		) . '</p>';

		wp_add_privacy_policy_content( 'Introtrace', wp_kses_post( wpautop( $text, false ) ) );
	}

	/**
	 * Renders the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		$active   = ! empty( $settings['enabled'] ) && '' !== $settings['org_id'];
		$name     = self::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Introtrace', 'introtrace' ); ?></h1>

			<p>
				<?php esc_html_e( 'Recover analytics data that ad blockers block. This plugin adds the Introtrace script to the top of your site’s head, ahead of your analytics and consent scripts.', 'introtrace' ); ?>
				<a href="https://introtrace.net/what-the-script-does" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What the script does and doesn’t do', 'introtrace' ); ?></a>
			</p>

			<?php if ( $active ) : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'The script is active on your public pages.', 'introtrace' ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'The script is not active. Enter your organization ID and turn it on.', 'introtrace' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="introtrace-org-id"><?php esc_html_e( 'Organization ID', 'introtrace' ); ?></label></th>
						<td>
							<input type="text" id="introtrace-org-id" class="regular-text code" name="<?php echo esc_attr( $name ); ?>[org_id]" value="<?php echo esc_attr( $settings['org_id'] ); ?>" autocomplete="off" spellcheck="false" />
							<p class="description">
								<?php esc_html_e( 'Open the WordPress tab in your Introtrace dashboard and copy your organization ID. You can also paste the whole script from the HTML snippet tab, and the ID is read from it.', 'introtrace' ); ?>
								<a href="https://introtrace.net/signup" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'No account yet? Create a free one.', 'introtrace' ); ?></a>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="introtrace-host"><?php esc_html_e( 'Recovery domain', 'introtrace' ); ?> <span class="description"><?php esc_html_e( '(optional)', 'introtrace' ); ?></span></label></th>
						<td>
							<input type="text" id="introtrace-host" class="regular-text code" name="<?php echo esc_attr( $name ); ?>[host]" value="<?php echo esc_attr( Introtrace_Validator::DEFAULT_HOST === $settings['host'] ? '' : $settings['host'] ); ?>" spellcheck="false" placeholder="<?php echo esc_attr( Introtrace_Validator::DEFAULT_HOST ); ?>" />
							<p class="description"><?php esc_html_e( 'Optional. Leave this empty to use the shared domain, cdn.introtrace.com. To use your own subdomain, for example stats.yoursite.com, you need a paid plan, a CNAME record for it, and the domain added in your Introtrace dashboard. Enter it here once it shows as active there.', 'introtrace' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Script', 'introtrace' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> />
								<?php esc_html_e( 'Add the script to my site', 'introtrace' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php if ( '' !== $settings['org_id'] ) : ?>
				<h2><?php esc_html_e( 'What this plugin adds', 'introtrace' ); ?></h2>
				<p class="description"><?php esc_html_e( 'This is the exact script printed in your page head. Nothing else is added.', 'introtrace' ); ?></p>
				<textarea readonly="readonly" rows="8" class="large-text code"><?php echo esc_textarea( Introtrace_Snippet::build_tag( Introtrace_Snippet::script_url( $settings['host'], $settings['org_id'] ) ) ); ?></textarea>
			<?php endif; ?>
		</div>
		<?php
	}
}
