<?php
/**
 * Adjacent project links from the front-page Work block order.
 *
 * @package Rm_Portfolio
 */

declare(strict_types=1);

namespace Rm_Portfolio;

/**
 * Renders previous / next project links on singular projects.
 */
final class Project_Nav {

	/**
	 * Output nav when the current project is in the Work block list.
	 */
	public static function render(): void {
		if ( ! is_singular( 'project' ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || null === self::link_data( (int) $post->ID ) ) {
			return;
		}

		$ids = self::work_project_ids();
		if ( array() === $ids ) {
			return;
		}

		$current = (int) $post->ID;
		$index   = array_search( $current, $ids, true );
		if ( false === $index ) {
			return;
		}

		$prev_id = $ids[ $index - 1 ] ?? null;
		$next_id = $ids[ $index + 1 ] ?? null;
		if ( null === $prev_id && null === $next_id ) {
			return;
		}

		$prev = null !== $prev_id ? self::link_data( $prev_id ) : null;
		$next = null !== $next_id ? self::link_data( $next_id ) : null;
		if ( null === $prev && null === $next ) {
			return;
		}
		?>
		<nav class="project-nav" aria-label="<?php echo esc_attr__( 'Projects', 'rm-portfolio' ); ?>">
			<?php if ( null !== $prev ) : ?>
				<a class="project-nav-link project-nav-prev" href="<?php echo esc_url( $prev['url'] ); ?>" rel="prev">
					<span class="project-nav-dir"><?php echo esc_html__( 'Previous', 'rm-portfolio' ); ?></span>
					<span class="project-nav-title"><?php echo esc_html( $prev['title'] ); ?></span>
				</a>
			<?php else : ?>
				<span class="project-nav-placeholder" aria-hidden="true"></span>
			<?php endif; ?>
			<?php if ( null !== $next ) : ?>
				<a class="project-nav-link project-nav-next" href="<?php echo esc_url( $next['url'] ); ?>" rel="next">
					<span class="project-nav-dir"><?php echo esc_html__( 'Next', 'rm-portfolio' ); ?></span>
					<span class="project-nav-title"><?php echo esc_html( $next['title'] ); ?></span>
				</a>
			<?php else : ?>
				<span class="project-nav-placeholder" aria-hidden="true"></span>
			<?php endif; ?>
		</nav>
		<?php
	}

	/**
	 * Ordered project IDs from the front page Work block. Empty if missing.
	 *
	 * @return list<int>
	 */
	private static function work_project_ids(): array {
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id <= 0 ) {
			return array();
		}

		$front = get_post( $front_id );
		if ( ! $front instanceof \WP_Post || 'publish' !== $front->post_status || '' !== $front->post_password || '' === $front->post_content ) {
			return array();
		}

		return self::find_work_project_ids( parse_blocks( $front->post_content ) );
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @return list<int>
	 */
	private static function find_work_project_ids( array $blocks ): array {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
			if ( 'acf/rm-work' === $name ) {
				$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
				$data  = isset( $attrs['data'] ) && is_array( $attrs['data'] ) ? $attrs['data'] : array();
				$raw   = isset( $data['projects'] ) && is_array( $data['projects'] ) ? $data['projects'] : array();
				$ids   = array();
				foreach ( $raw as $item ) {
					if ( ! is_int( $item ) && ( ! is_string( $item ) || ! ctype_digit( $item ) ) ) {
						continue;
					}
					$id = (int) $item;
					if ( $id > 0 && ! isset( $ids[ $id ] ) && null !== self::link_data( $id ) ) {
						$ids[ $id ] = $id;
					}
				}
				return array_values( $ids );
			}

			$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
			if ( array() !== $inner ) {
				$found = self::find_work_project_ids( $inner );
				if ( array() !== $found ) {
					return $found;
				}
			}
		}

		return array();
	}

	/**
	 * @return array{url: string, title: string}|null
	 */
	private static function link_data( int $post_id ): ?array {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || 'project' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}

		$url   = get_permalink( $post );
		$title = get_the_title( $post );
		if ( ! is_string( $url ) || '' === $url || ! is_string( $title ) || '' === $title ) {
			return null;
		}

		return array(
			'url'   => $url,
			'title' => $title,
		);
	}
}
