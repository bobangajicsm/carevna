<?php
/**
 * Placeholder sadržaj iz dizajna. Imena, cene i fotke su primeri (fotke su sa Unsplash-a)
 * i brišu se jednim klikom kada stignu pravi proizvodi.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

return array(

	'attributes' => array(
		'materijal' => array(
			'label' => 'Materijal',
			'terms' => array(
				'srebro-925'    => 'Srebro 925',
				'cirkon'        => 'cirkon',
				'tamni-cirkon'  => 'tamni cirkon',
				'zeleni-cirkon' => 'zeleni cirkon',
			),
		),
		'vrsta'     => array(
			'label' => 'Vrsta',
			'terms' => array(
				'sa-privescima'  => 'Sa privescima',
				'lancici'        => 'Lančići',
				'sa-srcima'      => 'Sa srcima',
				'sa-kamencicima' => 'Sa kamenčićima',
				'sa-inicijalima' => 'Sa inicijalima',
				'karike'         => 'Karike',
				'visece'         => 'Viseće',
			),
		),
		'duzina'    => array(
			'label' => 'Dužina lanca',
			'terms' => array(
				'40-cm' => '40 cm',
				'45-cm' => '45 cm',
				'50-cm' => '50 cm',
			),
		),
		'velicina'  => array(
			'label' => 'Veličina prstena',
			'terms' => array(
				'50' => '50',
				'52' => '52',
				'54' => '54',
				'56' => '56',
				'58' => '58',
			),
		),
	),

	// Naslov, uvod i vodič su u inc/category-texts.php.
	'categories' => array(
		'ogrlice'   => array(
			'name'  => 'Ogrlice',
			'order' => 1,
			'image' => '179fd7b25695ecce266ac899a218297d',
		),
		'mindjuse'  => array(
			'name'  => 'Minđuše',
			'order' => 2,
			'image' => 'cd10ef21285a55fdb9464428f4bc21cb',
		),
		'narukvice' => array(
			'name'  => 'Narukvice',
			'order' => 3,
			'image' => '2bc98f1d37c8d9c363c93980a48d90bf',
		),
		'prstenje'  => array(
			'name'  => 'Prstenje',
			'order' => 4,
			'image' => 'f5cbc041ffb130c638fa08954501470b',
		),
		'pokloni'   => array(
			'name'  => 'Pokloni',
			'order' => 5,
			'image' => '20fa76d608851980506a6b0e86737727',
		),
	),

	/*
	 * Fotke iz dizajna: ključ = ID fotke, vrednost = alt tekst.
	 */
	'images'     => array(
		'4605a5713056c9af4b6fffe5bbf114a4' => 'Devojka u beloj košulji nosi tanku srebrnu ogrlicu',
		'179fd7b25695ecce266ac899a218297d' => 'Tanki lančići na vratu',
		'cd10ef21285a55fdb9464428f4bc21cb' => 'Devojka nosi viseću minđušu sa kristalom',
		'2bc98f1d37c8d9c363c93980a48d90bf' => 'Narukvica sa privescima na ruci',
		'f5cbc041ffb130c638fa08954501470b' => 'Ruke sa srebrnim prstenjem',
		'0948b92db3d4746b59f41565ec673f2e' => 'Srebrna ogrlica sa kvadratnim privescem od cirkona',
		'89bf13df10b06f6acede87d1b2bc5ead' => 'Srebrne minđuše karike',
		'a5072a6715df03f226b09d8056e9b066' => 'Srebrni prsten sa dva reda cirkona',
		'2b518a31ac9c6166c2f5fae3da7186c2' => 'Srebrna narukvica lanac',
		'b7dae95bd64c9f44ff85e8a42e2ffc55' => 'Srebrna narukvica sa kristalima na tamnoj podlozi',
		'20fa76d608851980506a6b0e86737727' => 'Ogrlica u otvorenoj poklon kutijici',
		'20b14a030c1222ac74a2f70dcd0b4a1b' => 'Ruke sa srebrnim prstenjem preko bele košulje',
		'f1e02b3633eb126493c3b46846e0f950' => 'Devojka nosi minđuše i ogrlicu sa zelenim kamenom',
		'15be210d52c76249a2e25b68db7e91fc' => 'Srebrna ogrlica sa privescem u obliku srca',
		'd5ec0cc5cb8f7eb6efd70bba4ab152b0' => 'Srebrno prstenje sa cirkonima',
		'b30e5d5483513a027a5697eb8e913cd8' => 'Srebrna ogrlica sa privescem u obliku srca',
		'9365d2ccb74ba8700a656962f1653c41' => 'Tanka srebrna ogrlica sa malim srcima',
		'2fe612a94c581a6c5d2f0437300e3371' => 'Tanak srebrni lančić na vratu',
		'b212454549698323fb7e6c3885ca4c8d' => 'Srebrna ogrlica sa privescem drvo života',
		'b87ee6dee59c61ee85d971f46fb50f9a' => 'Srebrna ogrlica sa zelenim kamenčićima',
		'3621549f14a88302f55fead0110cdb1a' => 'Srebrna ogrlica sa velikim okruglim cirkonom',
		'b021a2aec2738b1c8e0aff5fac582abd' => 'Srebrna ogrlica sa pločicom',
		'7c886fa8d5f8fd98a8fcf96054713db1' => 'Srebrna ogrlica sa tamnim kamenom u obliku kapi',
		'c0d918cf22466f7eadfa0b19a51f989f' => 'Devojka nosi srebrnu ogrlicu sa zelenim privescem',
		'dfd38e3c1241cdbb502188dc2ba36fc2' => 'Srebrna ogrlica sa privescem od cirkona u obliku grane',
		'fd5527dcdaf3a2e45f6614600e48b4aa' => 'Ogrlica sa cirkonima, drugi ugao',
		'08b94720ccfaac826d68ee95ea8483c3' => 'Privezak od cirkona izbliza',
	),

	/*
	 * Proizvodi. type: necklace (varijacije po dužini), ring (varijacije po veličini), simple.
	 */
	'products'   => array(
		array( 'key' => 'cirkon', 'type' => 'necklace', 'name' => 'Ogrlica sa cirkonima', 'price' => 4490, 'badge' => 'Najprodavanije', 'img' => '0948b92db3d4746b59f41565ec673f2e', 'gallery' => array( 'fd5527dcdaf3a2e45f6614600e48b4aa', '4605a5713056c9af4b6fffe5bbf114a4', '08b94720ccfaac826d68ee95ea8483c3', '20fa76d608851980506a6b0e86737727' ), 'vrsta' => array( 'sa-privescima', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 120, 'cats' => array( 'ogrlice', 'pokloni' ) ),
		array( 'key' => 'srce', 'type' => 'necklace', 'name' => 'Ogrlica Srce', 'price' => 3990, 'badge' => 'Idealan poklon', 'img' => 'b30e5d5483513a027a5697eb8e913cd8', 'gallery' => array( '4605a5713056c9af4b6fffe5bbf114a4' ), 'vrsta' => array( 'sa-srcima', 'sa-privescima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 95, 'cats' => array( 'ogrlice', 'pokloni' ) ),
		array( 'key' => 'srca', 'type' => 'necklace', 'name' => 'Ogrlica sa srcima', 'price' => 4290, 'badge' => 'Novo', 'img' => '9365d2ccb74ba8700a656962f1653c41', 'gallery' => array( '2fe612a94c581a6c5d2f0437300e3371' ), 'vrsta' => array( 'sa-srcima' ), 'mat' => array( 'srebro-925' ), 'sales' => 60, 'cats' => array( 'ogrlice', 'pokloni' ) ),
		array( 'key' => 'lanac', 'type' => 'necklace', 'name' => 'Tanka ogrlica Lanac', 'price' => 3290, 'badge' => 'Za svaki dan', 'img' => '2fe612a94c581a6c5d2f0437300e3371', 'gallery' => array( '179fd7b25695ecce266ac899a218297d' ), 'vrsta' => array( 'lancici' ), 'mat' => array( 'srebro-925' ), 'sales' => 88, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'drvo', 'type' => 'necklace', 'name' => 'Ogrlica Drvo života', 'price' => 3890, 'badge' => '', 'img' => 'b212454549698323fb7e6c3885ca4c8d', 'gallery' => array( '4605a5713056c9af4b6fffe5bbf114a4' ), 'vrsta' => array( 'sa-privescima' ), 'mat' => array( 'srebro-925' ), 'sales' => 40, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'zeleni', 'type' => 'necklace', 'name' => 'Ogrlica sa zelenim kamenčićima', 'price' => 4790, 'badge' => '', 'img' => 'b87ee6dee59c61ee85d971f46fb50f9a', 'gallery' => array( 'c0d918cf22466f7eadfa0b19a51f989f' ), 'vrsta' => array( 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 35, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'solitar', 'type' => 'necklace', 'name' => 'Ogrlica Solitar', 'price' => 6990, 'badge' => '', 'img' => '3621549f14a88302f55fead0110cdb1a', 'gallery' => array( '08b94720ccfaac826d68ee95ea8483c3' ), 'vrsta' => array( 'sa-privescima', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 30, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'plocica', 'type' => 'necklace', 'name' => 'Ogrlica Pločica', 'price' => 3490, 'badge' => '', 'img' => 'b021a2aec2738b1c8e0aff5fac582abd', 'gallery' => array( '4605a5713056c9af4b6fffe5bbf114a4' ), 'vrsta' => array( 'sa-privescima', 'sa-inicijalima' ), 'mat' => array( 'srebro-925' ), 'sales' => 45, 'cats' => array( 'ogrlice', 'pokloni' ) ),
		array( 'key' => 'kap', 'type' => 'necklace', 'name' => 'Ogrlica Kap', 'price' => 4590, 'badge' => '', 'img' => '7c886fa8d5f8fd98a8fcf96054713db1', 'gallery' => array( '4605a5713056c9af4b6fffe5bbf114a4' ), 'vrsta' => array( 'sa-privescima', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'tamni-cirkon' ), 'sales' => 25, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'smaragd', 'type' => 'necklace', 'name' => 'Ogrlica Zelena kap', 'price' => 5490, 'badge' => 'Novo', 'img' => 'c0d918cf22466f7eadfa0b19a51f989f', 'gallery' => array( 'f1e02b3633eb126493c3b46846e0f950' ), 'vrsta' => array( 'sa-privescima', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'zeleni-cirkon' ), 'sales' => 20, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'kristal', 'type' => 'necklace', 'name' => 'Ogrlica Grana', 'price' => 5990, 'badge' => '', 'img' => 'dfd38e3c1241cdbb502188dc2ba36fc2', 'gallery' => array( '4605a5713056c9af4b6fffe5bbf114a4' ), 'vrsta' => array( 'sa-privescima', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 15, 'cats' => array( 'ogrlice' ) ),
		array( 'key' => 'tacka', 'type' => 'necklace', 'name' => 'Ogrlica Tačka', 'price' => 3590, 'badge' => '', 'img' => '4605a5713056c9af4b6fffe5bbf114a4', 'gallery' => array( '2fe612a94c581a6c5d2f0437300e3371' ), 'vrsta' => array( 'sa-privescima' ), 'mat' => array( 'srebro-925' ), 'sales' => 50, 'cats' => array( 'ogrlice' ) ),

		array( 'key' => 'karike', 'type' => 'simple', 'name' => 'Minđuše Karike', 'price' => 3290, 'badge' => 'Za svaki dan', 'img' => '89bf13df10b06f6acede87d1b2bc5ead', 'gallery' => array( 'cd10ef21285a55fdb9464428f4bc21cb' ), 'vrsta' => array( 'karike' ), 'mat' => array( 'srebro-925' ), 'sales' => 70, 'cats' => array( 'mindjuse', 'pokloni' ) ),
		array( 'key' => 'mindjuse-kap', 'type' => 'simple', 'name' => 'Minđuše Zelena kap', 'price' => 3990, 'badge' => '', 'img' => 'f1e02b3633eb126493c3b46846e0f950', 'gallery' => array( 'c0d918cf22466f7eadfa0b19a51f989f' ), 'vrsta' => array( 'visece', 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'zeleni-cirkon' ), 'sales' => 22, 'cats' => array( 'mindjuse' ) ),
		array( 'key' => 'mindjuse-kristal', 'type' => 'simple', 'name' => 'Minđuše Kristal', 'price' => 3490, 'badge' => 'Novo', 'img' => 'cd10ef21285a55fdb9464428f4bc21cb', 'gallery' => array(), 'vrsta' => array( 'visece' ), 'mat' => array( 'srebro-925' ), 'sales' => 18, 'cats' => array( 'mindjuse' ) ),

		array( 'key' => 'narukvica-lanac', 'type' => 'simple', 'name' => 'Narukvica Lanac', 'price' => 5290, 'badge' => 'Idealan poklon', 'img' => '2b518a31ac9c6166c2f5fae3da7186c2', 'gallery' => array( '2bc98f1d37c8d9c363c93980a48d90bf' ), 'vrsta' => array( 'lancici' ), 'mat' => array( 'srebro-925' ), 'sales' => 55, 'cats' => array( 'narukvice', 'pokloni' ) ),
		array( 'key' => 'narukvica-cirkoni', 'type' => 'simple', 'name' => 'Narukvica sa cirkonima', 'price' => 6490, 'badge' => '', 'img' => 'b7dae95bd64c9f44ff85e8a42e2ffc55', 'gallery' => array(), 'vrsta' => array( 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 12, 'cats' => array( 'narukvice' ) ),
		array( 'key' => 'narukvica-privesci', 'type' => 'simple', 'name' => 'Narukvica sa privescima', 'price' => 4890, 'badge' => '', 'img' => '2bc98f1d37c8d9c363c93980a48d90bf', 'gallery' => array(), 'vrsta' => array( 'sa-privescima', 'sa-srcima' ), 'mat' => array( 'srebro-925' ), 'sales' => 28, 'cats' => array( 'narukvice', 'pokloni' ) ),

		array( 'key' => 'prsten-talas', 'type' => 'ring', 'name' => 'Prsten Talas', 'price' => 3890, 'badge' => 'Novo', 'img' => 'a5072a6715df03f226b09d8056e9b066', 'gallery' => array( 'd5ec0cc5cb8f7eb6efd70bba4ab152b0' ), 'vrsta' => array( 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 33, 'cats' => array( 'prstenje' ) ),
		array( 'key' => 'prsten-leptir', 'type' => 'ring', 'name' => 'Prsten Leptir', 'price' => 3290, 'badge' => '', 'img' => 'f5cbc041ffb130c638fa08954501470b', 'gallery' => array(), 'vrsta' => array(), 'mat' => array( 'srebro-925' ), 'sales' => 26, 'cats' => array( 'prstenje', 'pokloni' ) ),
		array( 'key' => 'prsten-srce', 'type' => 'ring', 'name' => 'Prsten Srce', 'price' => 3590, 'badge' => '', 'img' => '20b14a030c1222ac74a2f70dcd0b4a1b', 'gallery' => array(), 'vrsta' => array( 'sa-srcima' ), 'mat' => array( 'srebro-925' ), 'sales' => 19, 'cats' => array( 'prstenje', 'pokloni' ) ),
		array( 'key' => 'prsten-solitar', 'type' => 'ring', 'name' => 'Prsten Solitar', 'price' => 5990, 'badge' => '', 'img' => 'd5ec0cc5cb8f7eb6efd70bba4ab152b0', 'gallery' => array( 'a5072a6715df03f226b09d8056e9b066' ), 'vrsta' => array( 'sa-kamencicima' ), 'mat' => array( 'srebro-925', 'cirkon' ), 'sales' => 14, 'cats' => array( 'prstenje' ) ),
	),

	'texts'      => array(
		'necklace' => array(
			'short' => 'Nežna ogrlica od srebra 925 za svaki dan. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'long'  => '<p>Placeholder opis. Pravi opis, mere i fotografije dodajemo kada izaberemo dobavljača.</p><ul><li>Srebro 925 sa žigom</li><li>Lanac u dužini po izboru: 40, 45 ili 50 cm</li><li>Stiže u poklon kutijici</li></ul>',
		),
		'ring'     => array(
			'short' => 'Prsten od srebra 925. Izaberi veličinu, a ako ne odgovara, menjamo je besplatno.',
			'long'  => '<p>Placeholder opis. Pravi opis, mere i fotografije dodajemo kada izaberemo dobavljača.</p><ul><li>Srebro 925 sa žigom</li><li>Veličine 50 do 58</li><li>Stiže u poklon kutijici</li></ul>',
		),
		'simple'   => array(
			'short' => 'Srebro 925 za svaki dan. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'long'  => '<p>Placeholder opis. Pravi opis, mere i fotografije dodajemo kada izaberemo dobavljača.</p><ul><li>Srebro 925 sa žigom</li><li>Stiže u poklon kutijici</li></ul>',
		),
	),
);
