<?php
/**
 * rm-portfolio theme — loads classes only.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

foreach ( glob( get_template_directory() . '/classes/class.*.php' ) as $filename ) {
	require_once $filename;
}
