<?php
/**
 * Footer atom: copyright line (site name + year; fail empty if name blank).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

$name = get_bloginfo( 'name', 'display' );
if ( ! is_string( $name ) || '' === $name ) {
	return;
}

$year = gmdate( 'Y' );
?>
<p class="copyright">
	&copy; <?php echo esc_html( $year ); ?> <?php echo esc_html( $name ); ?>
</p>
