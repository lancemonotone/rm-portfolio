<?php
/**
 * Header atom: brand mark (Customizer logo image, else site title text).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

use Rm_Portfolio\Header;

$logo = Header::site_logo_anchor_html( 'logo custom-logo-link' );
if ( '' !== $logo ) {
	echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in Header.
	return;
}

$name = get_bloginfo( 'name', 'display' );
if ( ! is_string( $name ) || '' === $name ) {
	return;
}
?>
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo" rel="home"><?php echo esc_html( $name ); ?></a>
