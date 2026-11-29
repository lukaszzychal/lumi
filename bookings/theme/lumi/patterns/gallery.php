<?php
/**
 * Title: Galeria salonu
 * Slug: lumi/gallery
 * Categories: gallery
 * Description: Sześć zdjęć z podpisami; właścicielka wymienia je w edytorze witryny.
 */

declare(strict_types=1);

$photos = [
	['gallery-1-balayage', 'Miodowy blond z balayage', 'Fotel 01 / Marta', 'Kobieta od tyłu z długimi falowanymi włosami w odcieniu miodowego blondu, w tle salon'],
	['gallery-2-tools', 'Nożyczki na dębowym blacie', 'Warsztat', 'Nożyczki fryzjerskie, grzebień i lniana ściereczka na dębowym blacie, obok butelka z atomizerem'],
	['gallery-3-bob', 'Francuski bob z miękką grzywką', 'Fotel 02 / Jakub', 'Uśmiechnięta kobieta w profilu z krótkim bobem i grzywką w salonie z łukowym oknem'],
	['gallery-4-interior', 'Cztery fotele i dużo światła', 'Przestrzeń', 'Wnętrze z czterema fotelami, okrągłymi lustrami i dużym łukowym oknem'],
	['gallery-5-wash', 'Mycie z masażem głowy', 'Stanowisko mycia', 'Dłonie myjące mokre ciemne włosy nad ceramiczną umywalką'],
	['gallery-6-manicure', 'Beauty corner: manicure w odcieniu nude', 'Stanowisko beauty', 'Dłonie z jasnym manicure trzymające ceramiczny kubek kawy'],
];
?>
<!-- wp:group {"anchor":"galeria","align":"wide","className":"lumi-gallery","style":{"spacing":{"padding":{"top":"var:preset|spacing|60"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide lumi-gallery" id="galeria" style="padding-top:var(--wp--preset--spacing--60)"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Sześć kadrów z codziennej pracy</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"ink-muted"} -->
<p class="has-ink-muted-color has-text-color">Zdjęcia poglądowe wygenerowane przez AI na potrzeby demo; docelowo zastąpią je fotografie z salonu.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"lumi-gallery__grid","layout":{"type":"default"}} -->
<div class="wp-block-group lumi-gallery__grid"><?php foreach ($photos as [$file, $title, $meta, $alt]) : ?><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url(get_theme_file_uri("assets/images/{$file}.webp")); ?>" alt="<?php echo esc_attr($alt); ?>"/><figcaption class="wp-element-caption"><?php echo esc_html($title); ?><br><em><?php echo esc_html($meta); ?></em></figcaption></figure>
<!-- /wp:image -->
<?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
