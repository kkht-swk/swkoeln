<?php
/**
* Search results page
*
* @link https://developer.wordpress.org/themes/basics/template-hierarchy/
*/

use Timber\Timber;

$templates = array( 'templates/search.twig', 'templates/archive.twig', 'templates/index.twig' );

$context          = Timber::context();
$context['title'] = 'Search results for ' . get_search_query();
//$context['posts'] = new Timber\PostQuery();

Timber::render( $templates, $context );
