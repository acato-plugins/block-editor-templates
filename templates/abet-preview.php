<?php
/**
 * The page a template list thumbnail shows: the template's blocks with the theme's styles.
 *
 * A theme can copy this file to its own folder to lay the thumbnail out like its pages, e.g. inside its
 * content container. It is shown at Preview::VIEWPORT_WIDTH pixels wide, scaled down, and prints no scripts.
 *
 * @package    Acato\Block_Editor_Templates
 * @subpackage Acato\Block_Editor_Templates\Templates
 */

use Acato\Block_Editor_Templates\Preview;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=<?php echo (int) Preview::VIEWPORT_WIDTH; ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'abet-template-preview-page' ); ?>>
<?php // .entry-content is where classic themes set the content width and spacing. ?>
<article class="abet-template hentry">
	<div class="entry-content">
		<?php abet_the_content(); ?>
	</div>
</article>
<?php wp_footer(); ?>
</body>
</html>
