<?php
/**
 * Vodič za dužinu lanca (ogrlice) ili veličinu prstena (prstenje).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product   = $args['product'];
$variation = carevna_variation_attribute( $product );
if ( ! $variation ) {
	return;
}

if ( 'pa_duzina' === $variation['taxonomy'] ) :
	$cards = array(
		'40-cm' => array( '40 cm', 'Leži uz vrat. Za tanke lančiće i male priveske.' ),
		'45-cm' => array( '45 cm', 'Najčešći izbor. Privezak pada tik ispod ključne kosti.' ),
		'50-cm' => array( '50 cm', 'Duža, lepo stoji preko džempera i uz dublji dekolte.' ),
	);
	?>
	<section id="vodic-duzina" class="size-guide">
		<div class="container size-guide__inner">
			<div class="size-guide__intro">
				<p class="script-label">ne znaš koju?</p>
				<h2 class="size-guide__title">Koja dužina lanca ti treba</h2>
				<p class="size-guide__text">Izmeri koncem oko vrata gde želiš da privezak padne, pa uporedi sa centimetrima.</p>
			</div>
			<?php foreach ( $cards as $slug => $card ) : ?>
				<div class="size-guide__card js-guide-card<?php echo $slug === $variation['default'] ? ' is-selected' : ''; ?>" data-value="<?php echo esc_attr( $slug ); ?>">
					<p class="size-guide__big"><?php echo esc_html( $card[0] ); ?></p>
					<p><?php echo esc_html( $card[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
else :
	?>
	<section id="vodic-velicina" class="size-guide">
		<div class="container size-guide__inner">
			<div class="size-guide__intro">
				<p class="script-label">ne znaš koju?</p>
				<h2 class="size-guide__title">Kako da izmeriš veličinu prstena</h2>
				<p class="size-guide__text">Veličina je obim prsta u milimetrima. Treba ti samo konac i lenjir.</p>
			</div>
			<div class="size-guide__card">
				<p class="size-guide__big">1</p>
				<p>Obmotaj konac oko prsta, tamo gde prsten stoji, i označi gde se spaja.</p>
			</div>
			<div class="size-guide__card">
				<p class="size-guide__big">2</p>
				<p>Izmeri konac lenjirom. 54 mm znači veličinu 54.</p>
			</div>
			<div class="size-guide__card">
				<p class="size-guide__big">3</p>
				<p>Ako si između dve veličine, uzmi veću. Ako ne odgovara, menjamo je besplatno.</p>
			</div>
		</div>
	</section>
	<?php
endif;
