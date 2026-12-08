<?php
/**
 * Template Name: Юридична сторінка
 *
 * Документ, який читають, а не розглядають: вузька колонка під довгий
 * текст і зміст збоку. Зміст будується з заголовків самого тексту —
 * редактор не мусить вести його руками й не забуде оновити.
 */

declare( strict_types = 1 );
get_header();

while ( have_posts() ) :
	the_post();
	$pid      = get_the_ID();
	$content = apply_filters( 'the_content', get_the_content() );

	// Проставляємо id заголовкам і збираємо з них зміст
	$toc = [];
	$content = (string) preg_replace_callback(
		'/<h2([^>]*)>(.*?)<\/h2>/is',
		static function ( array $m ) use ( &$toc ): string {
			$text = trim( wp_strip_all_tags( $m[2] ) );
			$slug = 'r' . ( count( $toc ) + 1 );
			$toc[] = [ 'id' => $slug, 'text' => $text ];
			return '<h2 id="' . esc_attr( $slug ) . '"' . $m[1] . '>' . $m[2] . '</h2>';
		},
		$content
	);
	$show_toc = get_field( 'show_toc', $pid ) && count( $toc ) > 2;
	$file     = get_field( 'file', $pid );
	$updated  = get_field( 'updated', $pid );
	?>
	<section class="wrap legal-head">
		<?php fr_breadcrumbs(); ?>
		<h1><span class="slash"><i></i><i></i></span><?php the_title(); ?></h1>
		<div class="legal-meta">
			<?php if ( $updated ) : ?>
				<?php
				// Українська локаль віддає місяць із великої — у середині
				// речення це помилка. Англійською, навпаки, велика літера
				// в назві місяця обовʼязкова, тож чіпаємо лише українську.
				$d = (string) wp_date( 'j F Y', strtotime( (string) $updated ) );
				if ( function_exists( 'fr_is_uk' ) && fr_is_uk() ) {
					$d = mb_strtolower( $d, 'UTF-8' );
				}
				?>
				<span><?php echo fr_icon( 'i-clock', 18 ); ?><?php
				/* translators: %s — дата оновлення документа. */
				printf( esc_html__( 'Оновлено %s', 'freeride' ), esc_html( $d ) );
				?></span>
			<?php endif; ?>
			<?php if ( is_array( $file ) && ! empty( $file['url'] ) ) : ?>
				<a href="<?php echo esc_url( $file['url'] ); ?>" download><?php echo fr_icon( 'i-doc', 18 ); ?><?php esc_html_e( 'Завантажити файлом', 'freeride' ); ?></a>
			<?php endif; ?>
		</div>
	</section>

	<section class="wrap legal<?php echo $show_toc ? '' : ' is-solo'; ?>">
		<?php if ( $show_toc ) : ?>
			<nav class="legal-toc" aria-label="<?php esc_attr_e( 'Зміст документа', 'freeride' ); ?>">
				<b><?php esc_html_e( 'Зміст', 'freeride' ); ?></b>
				<?php foreach ( $toc as $t ) : ?>
					<a href="#<?php echo esc_attr( $t['id'] ); ?>"><?php echo esc_html( $t['text'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<div class="legal-body entry"><?php echo $content; ?></div>
	</section>
	<?php
endwhile;

get_footer();
