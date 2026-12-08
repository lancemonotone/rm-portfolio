<?php
/**
 * Classic theme header — document start, .site open, header assembler.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if ( is_front_page() ) : ?>
<div class="light-film" aria-hidden="true">
	<span class="light-plate"></span>
	<span class="light-plate"></span>
	<span class="light-plate"></span>
</div>
<?php endif; ?>
<div class="site">
<?php
$header = get_stylesheet_directory() . '/parts/header/header.php';
if ( is_readable( $header ) ) {
	require $header;
}
