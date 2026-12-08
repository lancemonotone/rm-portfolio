<?php
/**
 * Single post template — header / main / footer via classic PHP (not FSE).
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

get_header();

$main = get_stylesheet_directory() . '/parts/main/main.php';
if ( is_readable( $main ) ) {
	require $main;
}

get_footer();
