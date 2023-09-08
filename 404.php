<?php
/**
 * The template for displaying 404 pages (Not Found)
 *
 * Methods for TimberHelper can be found in the /functions sub-directory
 *
 * @package  WordPress
 * @subpackage  Timber
 * @since    Timber 0.1
 */

$headers = array(
    "Knapp vorbei",
    "Ans Außennetz",
    "Übers Tor",
    "Ball ins Netz",
    "Seitenaus",
    "Pass ins Nichts",
    "Deutlich zu lang",
    "Regenpause",
    "Abgeprallt vom Pfosten",
);


$context = Timber::context();
$context['ueberschrift'] = $headers[array_rand($headers)];
Timber::render( '404.twig', $context );
