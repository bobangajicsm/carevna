<?php
/**
 * Kontakt: kanali, forma, česta pitanja, podaci o prodavcu.
 * Podaci se menjaju u Izgled → Prilagodi → Carevna.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

$carevna_email     = carevna_opt( 'email' );
$carevna_hours     = carevna_opt( 'hours' );
$carevna_insta     = carevna_opt( 'instagram' );
$carevna_handle    = carevna_instagram_handle();
$carevna_notice    = function_exists( 'carevna_contact_notice' ) ? carevna_contact_notice() : array();
$carevna_has_email = ! carevna_is_placeholder( $carevna_email ) && is_email( $carevna_email );
$carevna_has_phone = '' !== carevna_contact_target( 'viber' );

// Kanali: [klasa, ikona, naziv, vrednost, link, poziv ili napomena, da li je napomena].
// Broj i mejl se ne ispisuju (spam): linkovi otvaraju Viber, poziv ili mejl tek na klik.
$carevna_channels = array(
	array( 'contact-card--dark', 'chat', 'Viber', 'Pošalji poruku', carevna_contact_link( 'viber' ), 'Otvori Viber', false ),
	array( 'contact-card--sand', 'mail', 'Email', 'Pošalji mejl', $carevna_has_email ? carevna_contact_link( 'mejl' ) : '#kontakt-forma', 'Piši nam', false ),
	array( 'contact-card--blush', 'instagram', 'Instagram', $carevna_handle ? $carevna_handle : '[Instagram]', $carevna_insta, 'Piši u DM', false ),
	$carevna_has_phone
		? array( 'contact-card--line', 'phone', 'Telefon', 'Pozovi nas', carevna_contact_link( 'poziv' ), 'Pozovi', false )
		: array( 'contact-card--line', 'clock', 'Porudžbine', 'Primamo 0–24', '', 'Šaljemo radnim danima.', true ),
);
if ( ! carevna_is_placeholder( $carevna_hours ) && '' !== trim( $carevna_hours ) ) {
	$carevna_channels[] = array( 'contact-card--line', 'clock', 'Radno vreme', $carevna_hours, '', 'Porudžbine primamo 0–24.', true );
}
?>
<main id="main" class="site-main contact">
	<?php carevna_breadcrumb(); ?>

	<section class="container contact__top">
		<div class="contact__intro">
			<div class="contact__head">
				<p class="script-label">tu smo za svako pitanje</p>
				<h1 class="contact__title"><?php the_title(); ?></h1>
				<p class="contact__lead">Pitanje o veličini, dostavi ili poklonu? Najbrže nas dobijaš na Viberu.<span class="hide-mobile"> Možeš i da pošalješ poruku preko forme.</span></p>
			</div>

			<div class="contact-cards">
				<?php
				foreach ( $carevna_channels as $carevna_ch ) :
					$carevna_tag  = $carevna_ch[4] ? 'a' : 'div';
					$carevna_href = $carevna_ch[4] ? ' href="' . esc_url( $carevna_ch[4], array( 'http', 'https', 'mailto', 'viber' ) ) . '"' : '';
					$carevna_ext  = $carevna_ch[4] && 0 === strpos( $carevna_ch[4], 'http' ) ? ' target="_blank" rel="noopener"' : '';
					?>
					<<?php echo $carevna_tag . $carevna_href . $carevna_ext; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="contact-card <?php echo esc_attr( $carevna_ch[0] ); ?>">
						<span class="contact-card__icon"><?php echo carevna_icon( $carevna_ch[1], 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="contact-card__text">
							<span class="contact-card__label"><?php echo esc_html( $carevna_ch[2] ); ?></span>
							<span class="contact-card__value"><?php echo esc_html( $carevna_ch[3] ); ?></span>
							<?php if ( $carevna_ch[6] ) : ?>
								<span class="contact-card__note"><?php echo esc_html( $carevna_ch[5] ); ?></span>
							<?php else : ?>
								<span class="contact-card__cta"><?php echo esc_html( $carevna_ch[5] ); ?></span>
							<?php endif; ?>
						</span>
						<?php if ( $carevna_ch[4] ) : ?>
							<span class="contact-card__chev"><?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<?php endif; ?>
					</<?php echo $carevna_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<?php endforeach; ?>
			</div>
		</div>

		<form class="contact-form" id="kontakt-forma" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 class="contact-form__title">Pošalji poruku</h2>

			<?php if ( $carevna_notice ) : ?>
				<p class="contact-form__notice contact-form__notice--<?php echo esc_attr( $carevna_notice[0] ); ?>" role="<?php echo 'ok' === $carevna_notice[0] ? 'status' : 'alert'; ?>"><?php echo esc_html( $carevna_notice[1] ); ?></p>
			<?php endif; ?>

			<input type="hidden" name="action" value="carevna_contact">
			<input type="hidden" name="t" value="<?php echo (int) time(); ?>">
			<p class="contact-form__trap" aria-hidden="true">
				<label for="k-website">Ne popunjavaj ovo polje</label>
				<input type="text" id="k-website" name="website" tabindex="-1" autocomplete="off">
			</p>

			<label class="contact-form__field" for="k-ime"><span>Ime</span>
				<input id="k-ime" name="ime" type="text" autocomplete="name" placeholder="Kako da ti se obratimo" required maxlength="80">
			</label>
			<label class="contact-form__field" for="k-kontakt"><span>Email ili telefon</span>
				<input id="k-kontakt" name="kontakt" type="text" autocomplete="email" placeholder="Gde da ti odgovorimo" required maxlength="120">
			</label>
			<label class="contact-form__field" for="k-porudzbina"><span>Broj porudžbine <span class="contact-form__hint">(ako je imaš)</span></span>
				<input id="k-porudzbina" name="porudzbina" type="text" placeholder="npr. #1024" maxlength="40">
			</label>
			<label class="contact-form__field" for="k-poruka"><span>Poruka</span>
				<textarea id="k-poruka" name="poruka" rows="5" placeholder="Napiši šta te zanima" required maxlength="3000"></textarea>
			</label>
			<button type="submit" class="btn btn--dark btn--block contact-form__btn">Pošalji poruku</button>
			<p class="contact-form__note">Odgovaramo na email ili telefon koji ostaviš.</p>
		</form>
	</section>

	<section class="faq" aria-labelledby="faq-title">
		<div class="faq__inner">
			<div class="faq__head">
				<p class="script-label">možda je već ovde</p>
				<h2 class="faq__title" id="faq-title">Česta pitanja</h2>
			</div>
			<div class="faq__list">
				<?php foreach ( carevna_faq() as $carevna_i => $carevna_q ) : ?>
					<details class="faq__item" name="kontakt-faq" <?php echo 0 === $carevna_i ? 'open' : ''; ?>>
						<summary class="faq__q"><?php echo esc_html( $carevna_q[0] ); ?><?php echo carevna_icon( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
						<p class="faq__a"><?php echo wp_kses_post( $carevna_q[1] ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="container seller" aria-labelledby="seller-title">
		<div class="seller__intro">
			<h2 class="seller__title" id="seller-title">Podaci o firmi</h2>
			<p class="seller__text">Sajt carevna.rs vodi firma ispod. Prodavci nakita su navedeni u <a href="<?php echo esc_url( get_permalink( (int) get_option( 'woocommerce_terms_page_id' ) ) ); ?>">Uslovima kupovine</a>.</p>
		</div>
		<dl class="seller__data">
			<dt>Naziv</dt><dd><?php echo esc_html( carevna_opt( 'biz_name' ) ); ?></dd>
			<dt>PIB</dt><dd><?php echo esc_html( carevna_opt( 'biz_pib' ) ); ?></dd>
			<dt>Matični broj</dt><dd><?php echo esc_html( carevna_opt( 'biz_mb' ) ); ?></dd>
			<dt>Adresa</dt><dd><?php echo esc_html( carevna_opt( 'biz_address' ) ); ?></dd>
			<dt>Email</dt><dd><?php echo $carevna_has_email ? antispambot( $carevna_email ) : esc_html( $carevna_email ); // phpcs:ignore WordPress.Security.EscapeOutput ?></dd>
		</dl>
	</section>

	<?php
	// Tekst upisan u editor strane (ako ga ima) ide na kraj.
	while ( have_posts() ) :
		the_post();
		if ( '' !== trim( (string) get_the_content() ) ) :
			?>
			<div class="container page-content contact__extra"><?php the_content(); ?></div>
			<?php
		endif;
	endwhile;
	?>
</main>
<?php
get_footer();
