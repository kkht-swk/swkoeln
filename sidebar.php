<?php
/**
 * The Template for the sidebar containing the main widget area
 */
namespace swkoeln;

use Timber\Timber;

Timber::render( array( 'sidebar.twig' ), $data );
