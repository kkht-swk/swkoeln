<?php
/**
 * The template for the 404 page
 */

namespace swkoeln;

use Timber\Timber;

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
Timber::render( 'templates/404.twig', $context );