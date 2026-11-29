<?php
/**
 * Blog (strana sa objavama).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/blog/archive' );
get_footer();
