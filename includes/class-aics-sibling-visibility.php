<?php
/**
 * AI Content Signals - Sibling detection: Visibility (native-aeo-pack)
 *
 * AI Content Signals and Visibility are siblings in the AyudaWP family. When
 * Visibility is active and already does something AI Content Signals also
 * does, Visibility wins: AI Content Signals stops emitting that piece, says so
 * on its settings screen and dims the controls. Same contract VigIA follows
 * with Visibility (vigia/includes/class-sibling-visibility.php), on purpose.
 *
 * Function by function, never the whole plugin: a piece is yielded only while
 * Visibility is actually doing it, so nothing is ever left unemitted by both
 * ("someone always emits, Visibility first"). If Visibility is active but has
 * that piece turned off, AI Content Signals keeps emitting it and recommends
 * turning it on there.
 *
 * What Visibility can take over from this plugin:
 *   - robots:          (3.2.4) its robots.txt editor for AI writes a Disallow
 *                      group for the AI crawlers the user picks, plus any
 *                      free-form lines. For every crawler named there, AI
 *                      Content Signals writes no group of its own. A second
 *                      group for the same crawler would be merged with
 *                      Visibility's by the parser, and an Allow rule of ours
 *                      would then win the tie over its Disallow (RFC 9309, 2.2.2).
 *   - physical_robots: (3.2.4) its physical robots.txt mode. While it is on,
 *                      creating the physical file is Visibility's decision; this
 *                      plugin still keeps its own marked block inside the file.
 *   - content_signals, training_token, tdmrep, noai, bing: (3.5.0) the AI usage
 *                      signals themselves: the Content-Signal group for every
 *                      crawler with its legal text, the __usage_ai-training
 *                      group, the TDMRep manifest, noai/noimageai in the robots
 *                      meta tag and the X-Robots-Tag header, and Bing's AI
 *                      preferences. Asked piece by piece with
 *                      Native_AEO_Pack_Ai_Signals::handles(), which is true once
 *                      Visibility has taken charge of a piece even when it has
 *                      nothing to send (AI training "yes" with its noai switch on
 *                      sends no noai, and then this plugin must not add one).
 *                      While Visibility declares the signals, the values this
 *                      plugin still emits with (a crawler's own group, a piece
 *                      Visibility leaves off) are Visibility's, read with
 *                      Native_AEO_Pack_Ai_Signals::values(): the site states one
 *                      set of signals, never two.
 *   - ai_txt:          (1.6.0 here) the ai.txt file at /ai.txt, asked the same
 *                      way with handles( 'ai_txt' ). A Visibility that does not
 *                      know the piece answers false, and this plugin serves it.
 *
 * Integration contract, read without a hard dependency on the sibling's classes:
 *   - Presence:  constant NATIVE_AEO_PACK_VERSION (works on the front end too).
 *   - Settings:  option `native_aeo_pack_settings`, grouped by module, through
 *                Native_AEO_Pack_Settings::get() when loaded, raw option otherwise.
 *   - robots:    module `meta_tags` on AND the rules name at least one crawler:
 *                one picked in noindex.robots_block_ai, or a User-agent line in
 *                noindex.robots_custom. Until 1.4.0 the switch alone was enough,
 *                with an empty list too.
 *   - physical:  module `meta_tags` on AND noindex.robots_physical AND
 *                Visibility owns the root files on this site.
 *   - signals:   Native_AEO_Pack_Ai_Signals::handles( $piece ) and ::values(),
 *                both public static from Visibility 3.5.0, checked with
 *                class_exists() and method_exists(). An older Visibility, or one
 *                with the Meta Tags module off (the class is then not loaded on
 *                the front end), takes over none of them.
 *
 * @package AIContentSignals
 * @since   1.3.4
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detector and cession gate for the Visibility sibling plugin.
 */
class AICS_Sibling_Visibility {

	/**
	 * Visibility's single settings option.
	 */
	const SIBLING_OPTION = 'native_aeo_pack_settings';

	/**
	 * Visibility's slug on wordpress.org, for the install link.
	 */
	const SIBLING_SLUG = 'native-aeo-pack';

	/**
	 * Visibility's class for the AI usage signals (3.5.0).
	 */
	const SIGNALS_CLASS = 'Native_AEO_Pack_Ai_Signals';

	/**
	 * The AI usage signal pieces Visibility can take over (3.5.0).
	 *
	 * @var array<int,string>
	 */
	private static $signal_pieces = array( 'content_signals', 'training_token', 'tdmrep', 'noai', 'bing', 'ai_txt' );

	/**
	 * Top-level modules that default to enabled in Visibility, for the raw-option
	 * fallback. Mirrors Native_AEO_Pack_Settings::defaults()['modules'].
	 *
	 * @var array<int,string>
	 */
	private static $sibling_default_modules = array( 'meta_tags', 'noindex', 'sitemap', 'redirects' );

	/**
	 * Memo of the crawler tokens Visibility writes rules for, per request.
	 *
	 * @var array<int,string>|null
	 */
	private static $agents = null;

	/**
	 * Is the Visibility sibling present and loaded?
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'NATIVE_AEO_PACK_VERSION' );
	}

	/**
	 * Public display name for the sibling, for notices.
	 *
	 * @return string
	 */
	public static function name() {
		return 'Visibility';
	}

	/**
	 * URL of the Visibility screen where its robots.txt options and, from 3.5.0,
	 * its AI usage signals live.
	 *
	 * @return string Empty when the slug constant is not available.
	 */
	public static function settings_url() {
		if ( ! defined( 'NATIVE_AEO_PACK_SLUG' ) ) {
			return '';
		}

		return admin_url( 'admin.php?page=' . rawurlencode( (string) NATIVE_AEO_PACK_SLUG ) . '&tab=discover' );
	}

	/**
	 * Thickbox URL to install Visibility from the plugin directory.
	 *
	 * @return string
	 */
	public static function install_url() {
		return admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . self::SIBLING_SLUG . '&TB_iframe=true&width=772&height=618' );
	}

	/**
	 * Read a single Visibility setting from a module group.
	 *
	 * @param string $group   Module group (meta_tags, noindex, sitemap, modules).
	 * @param string $key     Key inside the group.
	 * @param mixed  $default Returned when the key is absent.
	 * @return mixed
	 */
	public static function setting( $group, $key, $default = null ) {
		if ( class_exists( 'Native_AEO_Pack_Settings' ) && method_exists( 'Native_AEO_Pack_Settings', 'get' ) ) {
			return Native_AEO_Pack_Settings::get( $group, $key, $default );
		}

		$option = get_option( self::SIBLING_OPTION, array() );
		if ( is_array( $option ) && isset( $option[ $group ] ) && is_array( $option[ $group ] ) && array_key_exists( $key, $option[ $group ] ) ) {
			return $option[ $group ][ $key ];
		}

		return $default;
	}

	/**
	 * Is a top-level Visibility module enabled?
	 *
	 * @param string $module Module key (meta_tags, noindex, sitemap).
	 * @return bool
	 */
	public static function module_enabled( $module ) {
		if ( class_exists( 'Native_AEO_Pack_Settings' ) && method_exists( 'Native_AEO_Pack_Settings', 'is_module_enabled' ) ) {
			return (bool) Native_AEO_Pack_Settings::is_module_enabled( $module );
		}

		$option = get_option( self::SIBLING_OPTION, array() );
		if ( is_array( $option ) && isset( $option['modules'][ $module ] ) ) {
			return ! empty( $option['modules'][ $module ] );
		}

		return in_array( $module, self::$sibling_default_modules, true );
	}

	/**
	 * Is Visibility writing robots.txt rules for at least one AI crawler?
	 *
	 * Until 1.4.0 this was true with the AI block switched on and no crawler
	 * picked, and the settings screen then said Visibility handled "0 AI
	 * crawlers". Nothing was ceded, but the notice described a takeover that was
	 * not happening.
	 *
	 * @return bool
	 */
	public static function emits_robots_ai() {
		return array() !== self::named_agents();
	}

	/**
	 * Is Visibility managing the physical robots.txt on this site?
	 *
	 * Its physical mode only acts where it owns the root files (a single site, or
	 * the main site of a subdirectory network with no other domains), so where it
	 * does not, it is not doing it and nothing is yielded.
	 *
	 * @return bool
	 */
	public static function manages_physical_robots() {
		if ( ! self::is_active() || ! self::module_enabled( 'meta_tags' ) ) {
			return false;
		}

		if ( ! (bool) self::setting( 'noindex', 'robots_physical', false ) ) {
			return false;
		}

		if ( class_exists( 'Native_AEO_Pack_Robots_Txt' ) && method_exists( 'Native_AEO_Pack_Robots_Txt', 'physical_allowed' ) ) {
			return (bool) Native_AEO_Pack_Robots_Txt::physical_allowed();
		}

		return ! is_multisite() || is_main_site();
	}

	/**
	 * Does this Visibility offer the AI usage signals (3.5.0 or later, with its
	 * signals class loaded)?
	 *
	 * Used to word the settings screen: recommending "set them in Visibility" to
	 * someone running a Visibility without them would be false.
	 *
	 * @since 1.5.0
	 *
	 * @return bool
	 */
	public static function offers_signals() {
		return self::is_active()
			&& class_exists( self::SIGNALS_CLASS )
			&& method_exists( self::SIGNALS_CLASS, 'handles' );
	}

	/**
	 * Has Visibility taken charge of one AI usage signal piece?
	 *
	 * @since 1.5.0
	 *
	 * @param string $piece One of self::$signal_pieces.
	 * @return bool
	 */
	private static function handles_piece( $piece ) {
		if ( ! self::offers_signals() ) {
			return false;
		}

		return (bool) call_user_func( array( self::SIGNALS_CLASS, 'handles' ), $piece );
	}

	/**
	 * The three signals as Visibility declares them, or null if it cannot say.
	 *
	 * Normalized against the closed vocabulary, so nothing Visibility stores
	 * outside it reaches any output of this plugin.
	 *
	 * @since 1.5.0
	 *
	 * @return array{search:string,ai_input:string,ai_train:string}|null
	 */
	public static function signal_values() {
		if ( ! self::offers_signals() || ! method_exists( self::SIGNALS_CLASS, 'values' ) ) {
			return null;
		}

		$values = call_user_func( array( self::SIGNALS_CLASS, 'values' ) );
		if ( ! is_array( $values ) ) {
			return null;
		}

		return array(
			'search'   => ayudawp_acs_sanitize_signal_value( $values['search'] ?? '' ),
			'ai_input' => ayudawp_acs_sanitize_signal_value( $values['ai_input'] ?? '' ),
			'ai_train' => ayudawp_acs_sanitize_signal_value( $values['ai_train'] ?? '' ),
		);
	}

	/**
	 * Should this plugin yield a piece to Visibility?
	 *
	 * True only while Visibility is actually doing that piece. The
	 * `ayudawp_acs_defer_to_visibility` filter (default true) lets a site keep
	 * this plugin's own output even then.
	 *
	 * @param string $signal 'robots', 'physical_robots', or since 1.5.0
	 *                       'content_signals', 'training_token', 'tdmrep',
	 *                       'noai' or 'bing', or since 1.6.0 'ai_txt'.
	 * @return bool
	 */
	public static function should_defer( $signal ) {
		if ( 'robots' === $signal ) {
			$doing = self::emits_robots_ai();
		} elseif ( 'physical_robots' === $signal ) {
			$doing = self::manages_physical_robots();
		} elseif ( in_array( $signal, self::$signal_pieces, true ) ) {
			$doing = self::handles_piece( $signal );
		} else {
			$doing = false;
		}

		if ( ! $doing ) {
			return false;
		}

		/**
		 * Filter whether AI Content Signals yields a piece to Visibility.
		 *
		 * Only fires while Visibility is actually doing that piece. Return false
		 * to keep AI Content Signals emitting it anyway.
		 *
		 * @since 1.3.4
		 * @since 1.5.0 Also for 'content_signals', 'training_token', 'tdmrep',
		 *              'noai' and 'bing'.
		 * @since 1.6.0 Also for 'ai_txt'.
		 *
		 * @param bool   $defer  Whether to yield to Visibility. Default true.
		 * @param string $signal The piece.
		 */
		return (bool) apply_filters( 'ayudawp_acs_defer_to_visibility', true, $signal );
	}

	/**
	 * The name a robots.txt parser matches in a User-agent value.
	 *
	 * Same rule as google/robotstxt (RobotsMatcher::ExtractUserAgent): the run of
	 * letters, "_" and "-" at the start, so "GPTBot/1.0" is read as "GPTBot".
	 * Applied to both sides of a comparison.
	 *
	 * @since 1.5.0
	 *
	 * @param string $value User-agent value or crawler name.
	 * @return string Empty when nothing matchable is left.
	 */
	public static function agent_token( $value ) {
		return preg_match( '/^[A-Za-z_-]+/', trim( (string) $value ), $matches ) ? $matches[0] : '';
	}

	/**
	 * Crawler tokens Visibility writes robots.txt rules for, whether or not this
	 * plugin yields them.
	 *
	 * The crawlers picked in its AI block, plus every User-agent named in its
	 * free-form lines (except the wildcard).
	 *
	 * @since 1.5.0
	 *
	 * @return array<int,string>
	 */
	private static function named_agents() {
		if ( null !== self::$agents ) {
			return self::$agents;
		}

		self::$agents = array();

		if ( ! self::is_active() || ! self::module_enabled( 'meta_tags' ) ) {
			return self::$agents;
		}

		$agents = array();

		if ( (bool) self::setting( 'noindex', 'robots_block_ai', false ) ) {
			if ( class_exists( 'Native_AEO_Pack_Settings' ) && method_exists( 'Native_AEO_Pack_Settings', 'get_robots_ai_agents' ) ) {
				$agents = (array) Native_AEO_Pack_Settings::get_robots_ai_agents();
			} else {
				$stored = self::setting( 'noindex', 'robots_ai_agents', array() );
				$agents = is_array( $stored ) ? $stored : array();
			}
		}

		// Read the way google/robotstxt reads them (robots.cc, last changed 27 Feb
		// 2026): a "#" starts a comment anywhere on the line, so
		// "User-agent: GPTBot # note" names GPTBot (1.3.4); the key may also be
		// written "useragent" or "user agent", typos the parser accepts on purpose
		// (ParsedRobotsKey::KeyIsUserAgent()), which 1.4.0 and earlier did not
		// read here; and a value starting with "*" plus a space is the wildcard.
		$custom = (string) self::setting( 'noindex', 'robots_custom', '' );
		foreach ( preg_split( '/\r\n|\r|\n/', $custom ) as $line ) {
			if ( ! preg_match( '/^\s*user(?:-| )?agent[^:#]*:([^#]*)/i', (string) $line, $matches ) ) {
				continue;
			}

			$value = trim( $matches[1] );
			if ( '' === $value || preg_match( '/^\*(\s|$)/', $value ) ) {
				continue;
			}

			$agents[] = $value;
		}

		foreach ( $agents as $agent ) {
			$token = is_string( $agent ) ? self::agent_token( $agent ) : '';
			if ( '' !== $token ) {
				self::$agents[] = $token;
			}
		}

		self::$agents = array_values( array_unique( self::$agents ) );

		return self::$agents;
	}

	/**
	 * Crawler tokens Visibility writes robots.txt rules for, while it does.
	 *
	 * Empty when nothing is yielded.
	 *
	 * @return array<int,string>
	 */
	public static function ceded_agents() {
		return self::should_defer( 'robots' ) ? self::named_agents() : array();
	}

	/**
	 * Is this crawler handled by Visibility right now?
	 *
	 * Compared the way robots.txt parsers match user agents: without case
	 * (RFC 9309, 2.2.1) and on the matchable part of the name (agent_token()).
	 *
	 * @param string $agent Crawler token as written in this plugin's settings.
	 * @return bool
	 */
	public static function is_agent_ceded( $agent ) {
		$agent = strtolower( self::agent_token( $agent ) );
		if ( '' === $agent ) {
			return false;
		}

		foreach ( self::ceded_agents() as $ceded ) {
			if ( strtolower( $ceded ) === $agent ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Forget the per-request memo (settings changes, tests).
	 */
	public static function reset() {
		self::$agents = null;
	}
}
