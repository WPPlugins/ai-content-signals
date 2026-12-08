<?php
/**
 * AI Content Signals - Shared signal resolver
 *
 * Pure, side-effect-free helpers that resolve the effective signals
 * (global, optionally overridden per entry) and translate them to the
 * directives used by the different output surfaces (robots.txt, HTTP
 * headers, HTML meta, TDMRep). Every surface consumes this single source
 * of truth so they never diverge.
 *
 * @package AIContentSignals
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize a value against the Content Signals vocabulary.
 *
 * The vocabulary is closed: 'yes', 'no' or '' (unspecified). Anything else is
 * discarded and treated as unspecified, so a value outside the vocabulary can
 * never reach robots.txt, an HTTP header, a meta tag or the TDMRep manifest.
 *
 * @since 1.3.2
 *
 * @param mixed $value Raw value.
 * @return string 'yes', 'no' or ''.
 */
function ayudawp_acs_sanitize_signal_value( $value ) {
	return in_array( $value, array( 'yes', 'no' ), true ) ? $value : '';
}

/**
 * Resolve the effective Content Signals.
 *
 * Returns the global signals, optionally overridden per post when a
 * 'post_id' is passed in the context. A per-entry value only overrides
 * when explicitly set ('yes' or 'no'); an empty value falls back to global.
 *
 * Since 1.5.0, while Visibility declares the AI usage signals (3.5.0 or later,
 * see AICS_Sibling_Visibility), each value it declares replaces the one stored
 * here, which waits until it stops. A value Visibility leaves unset keeps the
 * one stored here: Visibility only takes over the pieces that depend on a value
 * it declares (Native_AEO_Pack_Ai_Signals::handles()), so the others are this
 * plugin's to emit, with its own value. Whatever this plugin still emits (a
 * crawler's own group, a piece Visibility leaves) therefore agrees with
 * Visibility on every value both state, and each value has a single source.
 *
 * @param array $context Optional. Accepts 'post_id' to apply a per-entry override.
 * @return array {
 *     @type string $search   'yes'|'no'|''.
 *     @type string $ai_input 'yes'|'no'|''.
 *     @type string $ai_train 'yes'|'no'|''.
 * }
 */
function ayudawp_acs_get_effective_signals( $context = array() ) {
	$settings = get_option( 'ayudawp_acs_settings', array() );

	$signals = array(
		'search'   => ayudawp_acs_sanitize_signal_value( $settings['global_search'] ?? '' ),
		'ai_input' => ayudawp_acs_sanitize_signal_value( $settings['global_ai_input'] ?? '' ),
		'ai_train' => ayudawp_acs_sanitize_signal_value( $settings['global_ai_train'] ?? '' ),
	);

	// Visibility's value wherever it declares one; ours where it leaves it unset.
	$visibility = ayudawp_acs_signals_from_visibility();
	if ( is_array( $visibility ) ) {
		foreach ( array( 'search', 'ai_input', 'ai_train' ) as $key ) {
			if ( '' !== ( $visibility[ $key ] ?? '' ) ) {
				$signals[ $key ] = $visibility[ $key ];
			}
		}
	}

	// Per-entry override (written by the metabox module).
	if ( ! empty( $context['post_id'] ) ) {
		$override = get_post_meta( (int) $context['post_id'], '_ayudawp_acs_signals', true );

		if ( is_array( $override ) ) {
			foreach ( array( 'search', 'ai_input', 'ai_train' ) as $key ) {
				$value = ayudawp_acs_sanitize_signal_value( $override[ $key ] ?? '' );

				if ( '' !== $value ) {
					$signals[ $key ] = $value;
				}
			}
		}
	}

	return $signals;
}

/**
 * The global signals as Visibility declares them, while it does.
 *
 * An empty value is one Visibility leaves unset: the value stored here applies
 * to it (ayudawp_acs_get_effective_signals()).
 *
 * @since 1.5.0
 *
 * @return array{search:string,ai_input:string,ai_train:string}|null Null while
 *         Visibility declares none, so this plugin's own global values apply.
 */
function ayudawp_acs_signals_from_visibility() {
	if ( ! class_exists( 'AICS_Sibling_Visibility' ) || ! AICS_Sibling_Visibility::should_defer( 'content_signals' ) ) {
		return null;
	}

	return AICS_Sibling_Visibility::signal_values();
}

/**
 * Whether Visibility takes care of one AI usage signal piece right now.
 *
 * @since 1.5.0
 *
 * @param string $piece 'content_signals', 'training_token', 'tdmrep', 'noai' or 'bing'.
 * @return bool
 */
function ayudawp_acs_piece_is_ceded( $piece ) {
	return class_exists( 'AICS_Sibling_Visibility' ) && AICS_Sibling_Visibility::should_defer( $piece );
}

/**
 * Translate resolved signals into opt-out directives for HTML meta and HTTP headers.
 *
 * Only opt-out tokens are emitted, so nothing is returned unless the user has
 * reserved training rights. noai and noimageai map to ai-train=no.
 *
 * @param array $signals Resolved signals from ayudawp_acs_get_effective_signals().
 * @return array List of directive tokens, e.g. array( 'noai', 'noimageai' ).
 */
function ayudawp_acs_signals_to_directives( $signals ) {
	$directives = array();

	if ( isset( $signals['ai_train'] ) && 'no' === $signals['ai_train'] ) {
		$directives[] = 'noai';
		$directives[] = 'noimageai';
	}

	return $directives;
}

/**
 * Translate resolved signals into Bing's page-level AI preferences.
 *
 * Microsoft documents two of them, for Bingbot only, in a meta tag named
 * "Bingbot" or an X-Robots-Tag header prefixed with "Bingbot:"
 * (bing.com/webmasters/help/new-ai-preferences-2t1cc16d, read on 4 Dec 2026):
 * ai-training, which ai-train=no maps to, and ai-grounding, the input of
 * content into AI answers, which is what ai-input means in Content Signals.
 * Both default to allow, so only the opt-outs are returned. Grounding has no
 * robots.txt form for Bing, which makes this the only place ai-input=no reaches
 * it. Bing's intermediate "disallowextended" grounding value has no equivalent
 * here and is never emitted.
 *
 * @since 1.4.0
 *
 * @param array $signals Resolved signals from ayudawp_acs_get_effective_signals().
 * @return array<int,string> Directives, e.g. array( 'ai-training:disallow' ).
 */
function ayudawp_acs_signals_to_bing_directives( $signals ) {
	$directives = array();

	if ( isset( $signals['ai_train'] ) && 'no' === $signals['ai_train'] ) {
		$directives[] = 'ai-training:disallow';
	}

	if ( isset( $signals['ai_input'] ) && 'no' === $signals['ai_input'] ) {
		$directives[] = 'ai-grounding:disallow';
	}

	return $directives;
}
