<?php
/**
 * Classic theme footer — footer assembler, .site close, document end.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

$footer = get_stylesheet_directory() . '/parts/footer/footer.php';
if ( is_readable( $footer ) ) {
	require $footer;
}
?>
</div><!-- .site -->
<?php wp_footer(); ?>
</body>
</html>
