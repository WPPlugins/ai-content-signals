<?php
/**
 * AI Content Signals - Robots.txt Handler
 *
 * Manages both physical and virtual robots.txt files.
 *
 * @package AIContentSignals
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add Content Signals to virtual robots.txt
 *
 * The block is added whether or not the site asks search engines not to index
 * it. Until 1.3.3 this function returned early when $public was the string '0',
 * but core passes a boolean (`(bool) get_option( 'blog_public' )`,
 * wp-includes/functions.php:1726 in 7.1.4), so the check never fired for the
 * robots.txt WordPress serves, and the block has always been there. It only
 * fired when another plugin passed the raw option, as Visibility does when it
 * seeds a physical file, which left the block out of that file alone. Dropped
 * so every path agrees with what sites have always been served: a reservation
 * such as ai-train=no is worth declaring on a site that is not indexed too.
 *
 * @param string      $output Current robots.txt output.
 * @param bool|string $public Whether the site is public. Unused, see above.
 * @return string Modified robots.txt output.
 */
function ayudawp_acs_modify_robots( $output, $public ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- filter signature, see the docblock.
	$content_signals = ayudawp_acs_generate_content_signals();

	if ( ! empty( $content_signals ) ) {
		$output .= "\n" . $content_signals;
	}

	return $output;
}

/*
 * Priority of the robots.txt filter: after All in One SEO, which hooks at 10000
 * (app/Common/Tools/RobotsTxt.php:38 in 5.0.6.2) and rebuilds the whole file
 * from what it parses (extractRules(), :567-616). Its parser drops
 * Content-Signal and an empty Disallow:, so our group for all crawlers was left
 * with no rule and became a sibling of the next User-agent, whose rules
 * replace its own (:604-606). With the training token or a crawler blocked for
 * training after it, the file came out as User-agent: * / Disallow: /, the
 * whole site blocked and the core rules gone (1.4.0 and earlier, measured on
 * 8 Dec 2026). Visibility composes at 10001 for the same reason
 * (Native_AEO_Pack_Robots_Txt::FILTER_PRIORITY), and ours goes right after it,
 * so this filter still runs after Visibility's, as it did at 999.
 */
add_filter( 'robots_txt', 'ayudawp_acs_modify_robots', 10002, 2 );

/**
 * Initialize WP_Filesystem
 *
 * @return bool True if filesystem is available.
 */
function ayudawp_acs_init_filesystem() {
	global $wp_filesystem;

	if ( empty( $wp_filesystem ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}

	return ! empty( $wp_filesystem );
}

/**
 * Whether the current user may write the physical robots.txt.
 *
 * The file hangs off ABSPATH, and in a network that is a single directory
 * shared by every site: the physical robots.txt one site writes is the one
 * served to all of them. The settings that drive it, though, are stored per
 * site, so manage_options alone would let the administrator of any subsite
 * rewrite the file the whole network is served from, and manage_options is
 * precisely the capability every subsite administrator has. In a network the
 * bar is therefore the network capability.
 *
 * This only gates the physical file. The virtual robots.txt filter is per site
 * and stays available to every administrator, so a subsite keeps full control
 * of its own robots.txt output.
 *
 * @since 1.3.3
 *
 * @return bool True if the current user may write the shared file.
 */
function ayudawp_acs_can_write_shared_robots() {
	return is_multisite()
		? current_user_can( 'manage_network_options' )
		: current_user_can( 'manage_options' );
}

/**
 * Whether a physical robots.txt exists at the root of the install.
 *
 * Answered with file_exists() rather than WP_Filesystem because it is only ever
 * used to word a notice, and initialising the filesystem for that is wasteful.
 * Same approach as native-aeo-pack's htaccess_rule_present().
 *
 * @since 1.3.3
 *
 * @return bool True if the file is there.
 */
function ayudawp_acs_physical_robots_exists() {
	return file_exists( ABSPATH . 'robots.txt' );
}

/**
 * Whether the physical robots.txt is out of reach for the current user.
 *
 * Used to explain on screen why saving settings does not change the file.
 * Only ever true on a network: on a single site the settings page already
 * requires manage_options, which is the same bar the file has.
 *
 * @since 1.3.3
 *
 * @return bool True when the file is a network-only decision for this user.
 */
function ayudawp_acs_physical_robots_is_network_only() {
	return is_multisite() && ! ayudawp_acs_can_write_shared_robots();
}

/**
 * Crawler tokens that control how content is used, not whether it is fetched.
 *
 * Google-Extended and Applebot-Extended never crawl on their own: they are read
 * from robots.txt only to decide whether already fetched content may be used to
 * train models, and they are controlled with Allow/Disallow, not with
 * Content-Signal. For them, "AI Train: No" has to be written as a Disallow.
 *
 * @since 1.3.4
 *
 * @return array<int,string>
 */
function ayudawp_acs_usage_control_tokens() {
	/**
	 * Filter the crawler tokens whose robots.txt rule expresses the AI training
	 * preference itself.
	 *
	 * @since 1.3.4
	 *
	 * @param array<int,string> $tokens Default: Google-Extended, Applebot-Extended.
	 */
	return (array) apply_filters( 'ayudawp_acs_usage_control_tokens', array( 'Google-Extended', 'Applebot-Extended' ) );
}

/**
 * The rule line that closes one of our robots.txt groups.
 *
 * Every group needs a rule after its User-Agent line. Parsers skip lines they do
 * not know, Content-Signal included, so without a rule the next User-Agent line
 * would join this group (google/robotstxt only starts a new group after an allow
 * or disallow line, RobotsMatcher::HandleUserAgent()).
 *
 * The rule is an empty Disallow, which grants and forbids nothing: an empty
 * pattern matches with priority 0, and the parser treats a matching group whose
 * rules are all priority 0 as allowed (RobotsMatcher::disallow()). Until 1.3.3
 * it was "Allow: /", and that did grant something. Groups for the same crawler
 * are merged, and with an Allow and a Disallow of the same length the Allow
 * wins (RFC 9309, 2.2.2), so our Allow undid the "Disallow: /" that VigIA or
 * Visibility write to block a crawler, and the one of anyone writing
 * "User-agent: *" with "Disallow: /". This plugin declares how content may be
 * used; it never opens access.
 *
 * The one exception is a usage control token (see
 * ayudawp_acs_usage_control_tokens()) whose AI training preference is "no":
 * that preference is only ever read from its Disallow.
 *
 * @since 1.3.4
 *
 * @param string $agent    User-Agent of the group.
 * @param string $ai_train Effective AI training preference for it: 'yes', 'no' or ''.
 * @return string Rule line, with its trailing newline.
 */
function ayudawp_acs_group_rule( $agent, $ai_train ) {
	if ( 'no' === $ai_train ) {
		foreach ( ayudawp_acs_usage_control_tokens() as $token ) {
			if ( 0 === strcasecmp( trim( (string) $agent ), trim( (string) $token ) ) ) {
				return "Disallow: /\n";
			}
		}
	}

	return "Disallow:\n";
}

/**
 * The robots.txt user agent of the shared AI training preference.
 *
 * From draft-kelley-aipref-training-preference-signal, which takes the meaning of
 * "AI Training" from the IETF AIPREF vocabulary. Google and Microsoft announced
 * on 30 October 2026 that they will honor it.
 *
 * @since 1.4.0
 *
 * @return string
 */
function ayudawp_acs_training_token() {
	return '__usage_ai-training';
}

/**
 * The robots.txt group of the shared AI training preference, or nothing.
 *
 * Written only when the site owner turned it on and the global AI Train signal is
 * "no". The preference never comes from the User-Agent: * group, so it needs a
 * group of its own. A Disallow there is a preference against training on that
 * path; with no group there is no preference at all, and allowing is what
 * Google and Bing already assume, so "yes" and "not specified" write nothing.
 *
 * When Visibility already writes a group for the token in its robots.txt rules,
 * or takes care of the preference (3.5.0 and later), it wins and this one is not
 * added: both would be merged by the parser.
 *
 * @since 1.4.0
 *
 * @param array  $settings Plugin settings.
 * @param string $ai_train Effective global AI training preference: 'yes', 'no' or ''.
 * @return string The group with its trailing blank line, or ''.
 */
function ayudawp_acs_training_token_group( $settings, $ai_train ) {
	if ( 'yes' !== ( $settings['emit_training_token'] ?? 'no' ) || 'no' !== $ai_train ) {
		return '';
	}

	// Visibility writes the group itself from 3.5.0 when its switch is on, and
	// says nothing with AI training "yes": either way this one is not added.
	if ( AICS_Sibling_Visibility::is_agent_ceded( ayudawp_acs_training_token() ) || ayudawp_acs_piece_is_ceded( 'training_token' ) ) {
		return '';
	}

	return 'User-Agent: ' . ayudawp_acs_training_token() . "\nDisallow: /\n\n";
}

/**
 * Generate Content Signals text
 *
 * Since 1.5.0, while Visibility declares the signals (3.5.0 and later), it
 * writes the rights reservation and the User-Agent: * group itself, so they are
 * left out here; what stays are the groups of single crawlers, with the values
 * in effect wherever a crawler has none of its own (Visibility's where it
 * declares one, see ayudawp_acs_get_effective_signals()). With nothing left to
 * write the block is not written at all.
 *
 * @return string Generated Content Signals block for robots.txt, or '' when it has nothing to say.
 */
function ayudawp_acs_generate_content_signals() {
	$settings = get_option( 'ayudawp_acs_settings', array() );
	$output   = '';

	// Global settings (resolved through the shared resolver so every surface agrees).
	$effective = ayudawp_acs_get_effective_signals();

	if ( ! ayudawp_acs_piece_is_ceded( 'content_signals' ) ) {
		// Add legal text if enabled.
		if ( ( $settings['include_legal_text'] ?? 'yes' ) === 'yes' ) {
			$output .= ayudawp_acs_get_legal_text();
		}

		$signals = array();
		if ( ! empty( $effective['search'] ) ) {
			$signals[] = 'search=' . $effective['search'];
		}
		if ( ! empty( $effective['ai_input'] ) ) {
			$signals[] = 'ai-input=' . $effective['ai_input'];
		}
		if ( ! empty( $effective['ai_train'] ) ) {
			$signals[] = 'ai-train=' . $effective['ai_train'];
		}

		if ( ! empty( $signals ) ) {
			$output .= "User-Agent: *\n";
			$output .= 'Content-Signal: ' . implode( ', ', $signals ) . "\n";
			$output .= ayudawp_acs_group_rule( '*', '' ) . "\n";
		}
	}

	// Shared AI training preference, opt-in.
	$output .= ayudawp_acs_training_token_group( $settings, $effective['ai_train'] );

	// Bot-specific settings.
	$bot_settings = $settings['bot_settings'] ?? array();

	foreach ( $bot_settings as $bot => $bot_data ) {
		// Visibility writes the rules for this crawler: it wins, and a second
		// group of ours would only be merged with its own.
		if ( AICS_Sibling_Visibility::is_agent_ceded( $bot ) ) {
			continue;
		}

		$bot_signals = array();

		// Values stored before 1.3.2 were not checked against the vocabulary, so normalize on the way out too.
		$bot_search   = ayudawp_acs_sanitize_signal_value( $bot_data['search'] ?? '' );
		$bot_ai_input = ayudawp_acs_sanitize_signal_value( $bot_data['ai_input'] ?? '' );
		$bot_ai_train = ayudawp_acs_sanitize_signal_value( $bot_data['ai_train'] ?? '' );

		if ( '' !== $bot_search ) {
			$bot_signals[] = 'search=' . $bot_search;
		}
		if ( '' !== $bot_ai_input ) {
			$bot_signals[] = 'ai-input=' . $bot_ai_input;
		}
		if ( '' !== $bot_ai_train ) {
			$bot_signals[] = 'ai-train=' . $bot_ai_train;
		}

		if ( ! empty( $bot_signals ) ) {
			// A group of its own takes the crawler out of the User-Agent: * group,
			// so the training preference that counts for the rule is its override
			// or, failing that, the global one.
			$bot_train = '' !== $bot_ai_train ? $bot_ai_train : $effective['ai_train'];

			$output .= 'User-Agent: ' . $bot . "\n";
			$output .= 'Content-Signal: ' . implode( ', ', $bot_signals ) . "\n";
			$output .= ayudawp_acs_group_rule( $bot, $bot_train ) . "\n";
		}
	}

	// Custom bots.
	$custom_bots = $settings['custom_bots'] ?? array();
	foreach ( $custom_bots as $bot ) {
		if ( empty( $bot['name'] ) ) {
			continue;
		}

		if ( AICS_Sibling_Visibility::is_agent_ceded( $bot['name'] ) ) {
			continue;
		}

		$custom_signals = array();

		// Use specific setting if set, otherwise use global. Anything outside the
		// vocabulary normalizes to '', which falls back to the global signal.
		$search_value   = ayudawp_acs_sanitize_signal_value( $bot['search'] ?? '' );
		$ai_input_value = ayudawp_acs_sanitize_signal_value( $bot['ai_input'] ?? '' );
		$ai_train_value = ayudawp_acs_sanitize_signal_value( $bot['ai_train'] ?? '' );

		$search_value   = '' !== $search_value ? $search_value : $effective['search'];
		$ai_input_value = '' !== $ai_input_value ? $ai_input_value : $effective['ai_input'];
		$ai_train_value = '' !== $ai_train_value ? $ai_train_value : $effective['ai_train'];

		if ( '' !== $search_value ) {
			$custom_signals[] = 'search=' . $search_value;
		}
		if ( '' !== $ai_input_value ) {
			$custom_signals[] = 'ai-input=' . $ai_input_value;
		}
		if ( '' !== $ai_train_value ) {
			$custom_signals[] = 'ai-train=' . $ai_train_value;
		}

		if ( ! empty( $custom_signals ) ) {
			$output .= 'User-Agent: ' . $bot['name'] . "\n";
			$output .= 'Content-Signal: ' . implode( ', ', $custom_signals ) . "\n";
			$output .= ayudawp_acs_group_rule( $bot['name'], $ai_train_value ) . "\n";
		}
	}

	if ( '' === $output ) {
		return '';
	}

	return "\n# BEGIN AI Content Signals\n# Generated on " . gmdate( 'Y-m-d H:i:s' ) . " UTC\n\n" . $output . "# END AI Content Signals\n";
}

/**
 * Get legal text for Content Signals Policy
 *
 * @return string Legal text block as robots.txt comments.
 */
function ayudawp_acs_get_legal_text() {
	$text  = "# As a condition of accessing this website, you agree to abide by the following content signals:\n";
	$text .= "# (a) If a content-signal = yes, you may collect content for the corresponding use.\n";
	$text .= "# (b) If a content-signal = no, you may not collect content for the corresponding use.\n";
	$text .= "# (c) If the website operator does not include a content signal for a corresponding use,\n";
	$text .= "#     the website operator neither grants nor restricts permission via content signal\n";
	$text .= "#     with respect to the corresponding use.\n";
	$text .= "#\n";
	$text .= "# The content signals and their meanings are:\n";
	$text .= "# search: building a search index and providing search results\n";
	$text .= "#         (e.g., returning hyperlinks and short excerpts from your website's contents).\n";
	$text .= "#         Search does not include providing AI-generated search summaries.\n";
	$text .= "# ai-input: inputting content into one or more AI models\n";
	$text .= "#          (e.g., retrieval augmented generation, grounding, or other real-time\n";
	$text .= "#          taking of content for generative AI search answers).\n";
	$text .= "# ai-train: training or fine-tuning AI models.\n";
	$text .= "#\n";
	$text .= "# ANY RESTRICTIONS EXPRESSED VIA CONTENT SIGNALS ARE EXPRESS RESERVATIONS OF RIGHTS\n";
	$text .= "# UNDER ARTICLE 4 OF THE EUROPEAN UNION DIRECTIVE 2019/790 ON COPYRIGHT AND RELATED\n";
	$text .= "# RIGHTS IN THE DIGITAL SINGLE MARKET.\n\n";

	return $text;
}

/**
 * Create physical robots.txt with basic WordPress rules
 *
 * @return bool True on success, false on failure.
 */
function ayudawp_acs_create_physical_robots() {
	// The file is shared by the whole network, so the bar is the network
	// capability. Checked here and not only at the caller: every writer of this
	// file carries its own gate, so a future caller cannot bypass it.
	if ( ! ayudawp_acs_can_write_shared_robots() ) {
		return false;
	}

	if ( ! ayudawp_acs_init_filesystem() ) {
		return false;
	}

	global $wp_filesystem;
	$robots_file = ABSPATH . 'robots.txt';

	// Don't create if already exists.
	if ( $wp_filesystem->exists( $robots_file ) ) {
		return false;
	}

	// Check if root directory is writable.
	if ( ! $wp_filesystem->is_writable( ABSPATH ) ) {
		return false;
	}

	// Basic WordPress robots.txt content.
	$content  = "# Basic WordPress robots.txt\n";
	$content .= "# Created by AI Content Signals\n\n";
	$content .= "User-agent: *\n";
	$content .= "Disallow: /wp-admin/\n";
	$content .= "Allow: /wp-admin/admin-ajax.php\n";
	$content .= "Disallow: /wp-includes/\n";
	$content .= "Disallow: /wp-content/plugins/\n";
	$content .= "Disallow: /wp-content/themes/\n";
	$content .= "Disallow: /wp-content/cache/\n";
	$content .= "Disallow: /readme.html\n";
	$content .= "Disallow: /license.txt\n\n";

	// Add sitemap if available (native sitemaps ship with WordPress 5.5.1+, the plugin minimum).
	$sitemap_url = get_sitemap_url( 'index' );
	if ( $sitemap_url ) {
		$content .= 'Sitemap: ' . esc_url( $sitemap_url ) . "\n";
	}

	// Write to file.
	return $wp_filesystem->put_contents( $robots_file, $content, FS_CHMOD_FILE );
}

/**
 * Update physical robots.txt file if it exists
 *
 * @param array|null $settings Optional settings array; fetched from DB if null.
 * @return bool True on success, false on failure.
 */
function ayudawp_acs_update_physical_robots( $settings = null ) {
	// Same shared file, same bar. Note this runs on every save once the file
	// exists, whatever the create_physical_robots setting says: that setting
	// only governs creating the file, not rewriting it.
	if ( ! ayudawp_acs_can_write_shared_robots() ) {
		return false;
	}

	if ( ! ayudawp_acs_init_filesystem() ) {
		return false;
	}

	global $wp_filesystem;
	$robots_file = ABSPATH . 'robots.txt';

	// If settings not provided, get from database.
	if ( null === $settings ) {
		$settings = get_option( 'ayudawp_acs_settings', array() );
	}

	// Generate new Content Signals. Empty when Visibility writes everything this
	// plugin would (1.5.0): then the block is taken out and none is put back.
	$content_signals = ayudawp_acs_generate_content_signals();

	// Create physical robots.txt if option is enabled and file doesn't exist.
	// While Visibility's physical mode is on, whether the file exists is its
	// decision, not ours (AICS_Sibling_Visibility): we only keep our block in it.
	// Never created to hold an empty block: the file is there for the block.
	if ( ! $wp_filesystem->exists( $robots_file ) ) {
		if ( '' !== $content_signals && ( $settings['create_physical_robots'] ?? 'no' ) === 'yes' && ! AICS_Sibling_Visibility::should_defer( 'physical_robots' ) ) {
			ayudawp_acs_create_physical_robots();
		} else {
			return false;
		}
	}

	if ( ! $wp_filesystem->exists( $robots_file ) || ! $wp_filesystem->is_writable( $robots_file ) ) {
		return false;
	}

	// Read current content.
	$current_content = $wp_filesystem->get_contents( $robots_file );

	if ( false === $current_content ) {
		return false;
	}

	// Remove ALL Content Signals blocks using BEGIN/END markers.
	//
	// Replace with a newline, never with an empty string. The leading \n* in the
	// pattern swallows the line breaks in front of the block, so when the block
	// sits between two others (a very common case: other plugins append their own
	// blocks to robots.txt too) removing it would glue the preceding line to the
	// following one. A directive followed by a comment on the same line still
	// parses as that directive, so the join can silently turn a harmless removal
	// into an active rule the site owner never wrote.
	// The blank line keeps the spacing the block had, and cannot pile up: the
	// leading \n* eats every previous blank line before putting this one back.
	$pattern         = '/\n*# BEGIN AI Content Signals\n.*?# END AI Content Signals\n*/s';
	$removed         = 0;
	$current_content = preg_replace( $pattern, "\n\n", $current_content, -1, $removed );

	// preg_replace() returns null when PCRE fails (backtrack limit on a very large
	// file). Cast to a string, that would write a file holding only our block.
	if ( null === $current_content ) {
		return false;
	}

	// Nothing to add and nothing of ours in the file: it is someone else's, and
	// it is left exactly as it is (not rewritten, and not deleted when empty).
	if ( '' === $content_signals && 0 === $removed ) {
		return true;
	}

	// Trim any extra newlines. The leading ones only appear when the removed
	// block was at the very top of the file.
	$current_content = rtrim( ltrim( $current_content, "\n" ) );

	if ( '' === $content_signals ) {
		// Our block was all the file had: delete it rather than leave an empty
		// robots.txt that would shadow the virtual one, as the uninstaller does
		// (ayudawp_acs_remove_from_physical_robots()).
		if ( '' === $current_content ) {
			return (bool) $wp_filesystem->delete( $robots_file );
		}

		return $wp_filesystem->put_contents( $robots_file, $current_content . "\n", FS_CHMOD_FILE );
	}

	// Combine content, always leaving exactly one newline at the end so whatever
	// writes to robots.txt after us starts on its own line.
	$new_content = $current_content . "\n" . rtrim( $content_signals ) . "\n";

	// Write to file.
	return $wp_filesystem->put_contents( $robots_file, $new_content, FS_CHMOD_FILE );
}

/**
 * Tell a subsite administrator why the physical robots.txt did not change.
 *
 * Saying it beats failing silently: the settings themselves were saved, and
 * the signals do reach the crawlers through the virtual robots.txt, which is
 * per site. Only the shared file on disk is out of reach.
 *
 * Registered through add_settings_error(), which options.php stores in the
 * settings_errors transient before redirecting (wp-admin/options.php:367-376),
 * so the notice survives the redirect and shows on the settings page.
 *
 * @since 1.3.3
 */
function ayudawp_acs_notify_network_only() {
	if ( ! function_exists( 'add_settings_error' ) ) {
		return;
	}

	// What the site actually serves decides which half of the story is true, so
	// check the file rather than assume the reassuring case.
	if ( ayudawp_acs_physical_robots_exists() ) {
		$message = __( 'Your settings were saved, but the robots.txt file was not changed: it is a physical file at the root of the network, shared by every site on it, so only a network administrator can write it. While that file exists it is what every site serves, so your Content Signals do not reach robots.txt. The HTML meta tag, HTTP header and TDMRep surfaces below are per site and do work. Ask your network administrator to update the shared file.', 'ai-content-signals' );
	} else {
		$message = __( 'Your settings were saved. The physical robots.txt file was not created: it would sit at the root of the network, shared by every site on it, so only a network administrator can create it. Your Content Signals are served through this site own virtual robots.txt, which works normally.', 'ai-content-signals' );
	}

	add_settings_error(
		'ayudawp_acs',
		'ayudawp_acs_robots_network_only',
		esc_html( $message ),
		'warning'
	);
}

/**
 * Hook to update robots.txt after settings are saved
 *
 * @param array $old_value Previous settings.
 * @param array $new_value New settings.
 */
function ayudawp_acs_update_after_save( $old_value, $new_value ) {
	// Bail before touching the filesystem at all. The write functions carry
	// their own gate, so this is not what makes the save safe; it saves the
	// pointless work on every subsite save, and it is where there is enough
	// context to explain the outcome on screen.
	if ( ! ayudawp_acs_can_write_shared_robots() ) {
		if ( ayudawp_acs_physical_robots_is_network_only() ) {
			ayudawp_acs_notify_network_only();
		}
		return;
	}

	ayudawp_acs_update_physical_robots( $new_value );
}
add_action( 'update_option_ayudawp_acs_settings', 'ayudawp_acs_update_after_save', 10, 2 );

/**
 * Hook to update robots.txt after settings are added for the first time
 *
 * @param string $option Option name.
 * @param mixed  $value  Option value.
 */
function ayudawp_acs_update_after_add( $option, $value ) {
	// Same reasoning as ayudawp_acs_update_after_save(). No notice here: this
	// fires on activation, where the administrator did not ask for anything to
	// be written and a warning would only be noise.
	if ( ! ayudawp_acs_can_write_shared_robots() ) {
		return;
	}

	ayudawp_acs_update_physical_robots( $value );
}
add_action( 'add_option_ayudawp_acs_settings', 'ayudawp_acs_update_after_add', 10, 2 );

/**
 * The marked block of this plugin, without the line that changes on every run.
 *
 * @since 1.3.4
 *
 * @param string $text robots.txt content or a generated block.
 * @return string|null The block without its "# Generated on" line, or null if there is none.
 */
function ayudawp_acs_comparable_block( $text ) {
	if ( ! preg_match( '/# BEGIN AI Content Signals\n.*?# END AI Content Signals/s', (string) $text, $matches ) ) {
		return null;
	}

	return trim( (string) preg_replace( '/^# Generated on [^\n]*\n/m', '', $matches[0] ) );
}

/**
 * Whether the physical robots.txt holds a block of ours that no longer matches.
 *
 * Only a block that is already in the file counts: a file without one is not
 * stale, it simply is not ours.
 *
 * @since 1.3.4
 *
 * @return bool True if our block is in the file and differs from what we generate now.
 */
function ayudawp_acs_physical_block_is_stale() {
	if ( ! ayudawp_acs_physical_robots_exists() || ! ayudawp_acs_init_filesystem() ) {
		return false;
	}

	global $wp_filesystem;
	$current = $wp_filesystem->get_contents( ABSPATH . 'robots.txt' );
	if ( false === $current ) {
		return false;
	}

	$in_file = ayudawp_acs_comparable_block( $current );

	return null !== $in_file && ayudawp_acs_comparable_block( ayudawp_acs_generate_content_signals() ) !== $in_file;
}

/**
 * Bring our block in the physical robots.txt up to date when it no longer matches.
 *
 * The block in a physical file is only written when this plugin's settings are
 * saved, so it went stale whenever what we generate changed for any other
 * reason: an update of the plugin that changes the output (1.3.4 does), or
 * Visibility starting or stopping to handle a crawler. It also lands in files
 * we did not write: Visibility seeds the physical robots.txt it creates with
 * the virtual one, our block included, and from then on nobody refreshed it.
 *
 * Runs on admin_init and is cheap when there is nothing to do: one
 * file_exists() unless a physical file is there. It only refreshes a block that
 * is already in the file (never adds one, never creates the file), under the
 * same capability as every other writer of the file.
 *
 * Single sites only. On a network the file is shared and the settings it would
 * be rewritten from are per site, saved by administrators who need no network
 * rights to save them (see ayudawp_acs_can_write_shared_robots()). Rewriting
 * the file because a network administrator happens to open a dashboard would
 * let those settings decide what the whole network serves without anybody with
 * network rights choosing to write it, which is the line 1.3.3 drew. There the
 * block is refreshed when a network administrator saves the settings, as
 * before, and the settings page tells them when it is out of date.
 *
 * @since 1.3.4
 *
 * @return bool True if the file was rewritten.
 */
function ayudawp_acs_maybe_refresh_physical_robots() {
	if ( is_multisite() || wp_doing_ajax() ) {
		return false;
	}

	if ( ! ayudawp_acs_can_write_shared_robots() || ! ayudawp_acs_physical_block_is_stale() ) {
		return false;
	}

	return (bool) ayudawp_acs_update_physical_robots();
}
add_action( 'admin_init', 'ayudawp_acs_maybe_refresh_physical_robots' );

/**
 * Forget what was read from Visibility when its settings change in this request.
 *
 * @since 1.3.4
 */
function ayudawp_acs_reset_sibling_memo() {
	AICS_Sibling_Visibility::reset();
}
add_action( 'update_option_native_aeo_pack_settings', 'ayudawp_acs_reset_sibling_memo' );
add_action( 'add_option_native_aeo_pack_settings', 'ayudawp_acs_reset_sibling_memo' );

/**
 * Remove Content Signals from physical robots.txt
 *
 * Called from uninstall.php during plugin removal.
 *
 * @return bool True on success, false on failure.
 */
function ayudawp_acs_remove_from_physical_robots() {
	// Same shared file, same bar, with one documented exception: during
	// uninstall there is no user in context (WP-CLI, cron), and core has
	// already authorised the actor, because delete_plugins maps to
	// do_not_allow for anyone who is not a super admin on a network
	// (wp-includes/capabilities.php:619-643, WordPress 7.1). WP_UNINSTALL_PLUGIN
	// is defined by wp_uninstall_plugin() alone, never by a request.
	if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) && ! ayudawp_acs_can_write_shared_robots() ) {
		return false;
	}

	if ( ! ayudawp_acs_init_filesystem() ) {
		return false;
	}

	global $wp_filesystem;
	$robots_file = ABSPATH . 'robots.txt';

	if ( ! $wp_filesystem->exists( $robots_file ) || ! $wp_filesystem->is_writable( $robots_file ) ) {
		return false;
	}

	// Read current content.
	$current_content = $wp_filesystem->get_contents( $robots_file );

	if ( false === $current_content ) {
		return false;
	}

	// Remove ALL Content Signals blocks using BEGIN/END markers. Replaced with a
	// newline rather than an empty string for the reason documented in
	// ayudawp_acs_update_physical_robots(): an empty string glues the line before
	// the block to the line after it.
	$pattern     = '/\n*# BEGIN AI Content Signals\n.*?# END AI Content Signals\n*/s';
	$new_content = preg_replace( $pattern, "\n\n", $current_content );

	// Null means PCRE failed, and an empty string below would delete the file.
	if ( null === $new_content ) {
		return false;
	}

	// Trim any extra newlines.
	$new_content = rtrim( ltrim( $new_content, "\n" ) );

	// Our block was all the file had: delete it rather than leave an empty
	// robots.txt behind. A web server serves a physical robots.txt even when it
	// is empty, and that shadows the virtual one WordPress generates, so the site
	// would silently lose its core directives and its Sitemap line.
	if ( '' === $new_content ) {
		return (bool) $wp_filesystem->delete( $robots_file );
	}

	// Leave exactly one newline at the end, so the next plugin that appends to
	// robots.txt starts on its own line.
	return $wp_filesystem->put_contents( $robots_file, $new_content . "\n", FS_CHMOD_FILE );
}
