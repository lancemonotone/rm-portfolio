<?php
/**
 * Free Easy Fancybox upgrades: FancyBox 2 + click-zoom + size toggle toolbar.
 *
 * Classic has no image zoom UI. V2 supports zoomClick and a buttons helper
 * (Toggle size = fit viewport vs actual). Thumbs filter also loads the buttons
 * assets (Easy Fancybox quirk: buttons enqueue is gated on add_thumbs).
 *
 * Prev/next + toolbar use theme thin SVG / currentColor (not Fancybox PNG sprite).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Forces FancyBox 2 and injects free zoom / toggle helpers.
 */
final class Fancybox_Enhance {

	private const SVG_PREV = '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.7 4.3a1 1 0 0 1 0 1.4L8.4 10l4.3 4.3a1 1 0 1 1-1.4 1.4l-5-5a1 1 0 0 1 0-1.4l5-5a1 1 0 0 1 1.4 0z"/></svg>';

	private const SVG_NEXT = '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7.3 4.3a1 1 0 0 1 1.4 0l5 5a1 1 0 0 1 0 1.4l-5 5a1 1 0 1 1-1.4-1.4L11.6 10 7.3 5.7a1 1 0 0 1 0-1.4z"/></svg>';

	private const SVG_PLAY = '<svg class="fb-icon-play" width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4.75v10.5l8.25-5.25L7 4.75z"/></svg>';

	private const SVG_PAUSE = '<svg class="fb-icon-pause" width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6 5h2.75v10H6zm5.25 0H14v10h-2.75z"/></svg>';

	private const SVG_TOGGLE = '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11 4h5v5h-1.75V7.01l-4.12 4.12-1.24-1.24L13 5.75H11V4zM4 11h1.75v2.24l4.12-4.12 1.24 1.24L7 13.24V11H4v5h5v-1.75H6.76L10.88 10.1l-1.24-1.24L5.75 13V11z"/></svg>';

	private const SVG_CLOSE = '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M5.3 5.3a1 1 0 0 1 1.4 0L10 8.6l3.3-3.3a1 1 0 1 1 1.4 1.4L11.4 10l3.3 3.3a1 1 0 0 1-1.4 1.4L10 11.4l-3.3 3.3a1 1 0 0 1-1.4-1.4L8.6 10 5.3 6.7a1 1 0 0 1 0-1.4z"/></svg>';

	public function __construct() {
		add_action( 'init', array( $this, 'ensure_fancybox2' ), 5 );
		add_filter( 'easy_fancybox_add_thumbs', '__return_true' );
		add_filter( 'easy_fancybox_add_buttons', '__return_true' );
		add_filter( 'easy_fancybox_fb_opts', array( $this, 'fb_opts' ) );
	}

	/**
	 * V2 only exposes zoomClick / buttons helpers.
	 * Also persists title options: FancyBox2 bind uses get_option( titleShow )
	 * without a default, so a missing row disables helpers.title even though
	 * the schema default is on — captions then vanish.
	 */
	public function ensure_fancybox2(): void {
		if ( ! defined( 'EASY_FANCYBOX_DIR' ) ) {
			return;
		}

		$current = (string) get_option( 'fancybox_scriptVersion', 'classic' );
		if ( 'fancyBox2' !== $current ) {
			update_option( 'fancybox_scriptVersion', 'fancyBox2' );
		}

		// Captions: link title → img alt (titleFromAlt). Media_Gallery fills both.
		if ( ! get_option( 'fancybox_titleShow' ) ) {
			update_option( 'fancybox_titleShow', '1' );
		}
		if ( ! get_option( 'fancybox_titleFromAlt' ) ) {
			update_option( 'fancybox_titleFromAlt', '1' );
		}
		// Bottom pad inside white frame (matches former Classic “inside” captions).
		if ( 'inside' !== (string) get_option( 'fancybox_titlePosition2', '' ) ) {
			update_option( 'fancybox_titlePosition2', 'inside' );
		}
	}

	/**
	 * @param array<string, mixed> $opts FancyBox 2 global options.
	 * @return array<string, mixed>
	 */
	public function fb_opts( array $opts ): array {
		$opts['zoomClick'] = true;

		// Room above wrap for control row (close / nav / toolbar) + admin bar.
		$opts['margin'] = array( 88, 56, 56, 56 );

		if ( ! isset( $opts['helpers'] ) || ! is_array( $opts['helpers'] ) ) {
			$opts['helpers'] = array();
		}

		$prev_label   = esc_attr__( 'Previous', 'rm-portfolio' );
		$next_label   = esc_attr__( 'Next', 'rm-portfolio' );
		$play_label   = esc_attr__( 'Start slideshow', 'rm-portfolio' );
		$toggle_label = esc_attr__( 'Toggle size', 'rm-portfolio' );
		$close_label  = esc_attr__( 'Close', 'rm-portfolio' );

		$opts['helpers']['buttons'] = array(
			'position'   => 'top',
			'skipSingle' => false,
			// No btnClose here — skin close (corner) is the single close control.
			'tpl'        => '<div id="fancybox-buttons"><ul>'
				. '<li><button type="button" class="btnPrev" title="' . $prev_label . '" aria-label="' . $prev_label . '">' . self::SVG_PREV . '</button></li>'
				. '<li><button type="button" class="btnPlay" title="' . $play_label . '" aria-label="' . $play_label . '">' . self::SVG_PLAY . self::SVG_PAUSE . '</button></li>'
				. '<li><button type="button" class="btnNext" title="' . $next_label . '" aria-label="' . $next_label . '">' . self::SVG_NEXT . '</button></li>'
				. '<li><button type="button" class="btnToggle" title="' . $toggle_label . '" aria-label="' . $toggle_label . '">' . self::SVG_TOGGLE . '</button></li>'
				. '</ul></div>',
		);

		$opts['helpers']['thumbs'] = array(
			'width'    => 72,
			'height'   => 72,
			'position' => 'bottom',
		);

		$opts['tpl'] = array(
			'prev'  => '<button type="button" class="fancybox-nav fancybox-prev button work-nav work-nav-prev" title="' . $prev_label . '" aria-label="' . $prev_label . '">' . self::SVG_PREV . '</button>',
			'next'  => '<button type="button" class="fancybox-nav fancybox-next button work-nav work-nav-next" title="' . $next_label . '" aria-label="' . $next_label . '">' . self::SVG_NEXT . '</button>',
			'close' => '<button type="button" title="' . $close_label . '" class="fancybox-item fancybox-close" aria-label="' . $close_label . '">' . self::SVG_CLOSE . '</button>',
		);

		return $opts;
	}
}

new Fancybox_Enhance();
