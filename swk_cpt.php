<?php

function create_swk_posttypes()
{
    /* Spieler */
    register_post_type(
        'spieler',
        array(
            'labels' => array(
                'name' => __('Spieler'),
                'singular_name' => __('Spieler'),
                'menu_name' => __('Spieler'),
                'all_items' => __('Alle Spieler'),
                'add_new' => __('Neu hinzufügen'),
                'add_new_item' => __('Neue:n Spieler:in hinzufügen'),
                'edit_item' => __('Spieler:in bearbeiten'),
                'new_item' => __('Spieler:in neu hinzufügen'),
                'view_item' => __('Spieler:in anzeigen'),
                'view_items' => __('Spieler:innen anzeigen'),
                'search_items' => __('Spieler:innen durchsuchen'),
                'not_found' => __('Keine Spieler:innen gefunden'),
                'not_found_in_trash' => __('Keine Spieler:innen im Papierkorb gefunden'),
                'parent' => __('Übergeordnete:r Spierl:in:'),
                'featured_image' => __('Beitragsbild für diese:n Spieler:in'),
                'set_featured_image' => __('Beitragsbild für diese:n Spieler:in festlegen'),
                'remove_featured_image' => __('Beitragsbild von diese:m Spieler:in entfernen'),
                'use_featured_image' => __('Als Beitragsbild für diese:n Spieler:in verwenden'),
                'archives' => __('Spieler-Archiv'),
                'insert_into_item' => __('In Spieler einfügen'),
                'uploaded_to_this_item' => __('Zu diese:m Spieler:in hochladen'),
                'filter_items_list' => __('Spieler-Liste filtern'),
                'items_list_navigation' => __('Navigation der Spieler-Liste'),
                'items_list' => __('Spieler-Liste'),
                'attributes' => __('Spieler-Eigenschaften'),
                'name_admin_bar' => __('Spieler'),
                'item_published' => __('Spieler:in veröffentlicht'),
                'item_published_privately' => __('Spieler:in privat veröffentlicht.'),
                'item_reverted_to_draft' => __('Spieler:in auf Entwurf zurückgesetzt.'),
                'item_scheduled' => __('Spieler:in geplant'),
                'item_updated' => __('Spieler:in aktualisiert.'),
                'parent_item_colon' => __('Übergeordnete Spieler:in:'),
            ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array('slug' => 'spieler'),
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-universal-access',
            'supports' => array('title', 'author', 'revisions'),
            'publicly_queryable'  => false,   // no single display, no search, no permalink
        )
    );

    /* Mannschaft */
    register_post_type(
        'mannschaft',
        array(
            'labels' => array(
                'name' => __('Mannschaften'),
                'singular_name' => __('Mannschaft'),
                'menu_name' => __('Mannschaften'),
                'all_items' => __('Alle Mannschaften'),
                'add_new' => __('Neu hinzufügen'),
                'add_new_item' => __('Neue Mannschaft hinzufügen'),
                'edit_item' => __('Mannschaft bearbeiten'),
                'new_item' => __('Mannschaft neu hinzufügen'),
                'view_item' => __('Mannschaft anzeigen'),
                'view_items' => __('Mannschaften anzeigen'),
                'search_items' => __('Mannschaften durchsuchen'),
                'not_found' => __('Keine Mannschaft(en) gefunden'),
                'not_found_in_trash' => __('Keine Mannschaft(en) im Papierkorb gefunden'),
                'parent' => __('Übergeordnete Mannschaft'),
                'featured_image' => __('Beitragsbild für diese Mannschaft'),
                'set_featured_image' => __('Beitragsbild für diese Mannschaft festlegen'),
                'remove_featured_image' => __('Beitragsbild von dieser Mannschaft entfernen'),
                'use_featured_image' => __('Als Beitragsbild für diese Mannschaft verwenden'),
                'archives' => __('Mannschafts-Archiv'),
                'insert_into_item' => __('In Mannschaft einfügen'),
                'uploaded_to_this_item' => __('Zu dieser Mannschaft hochladen'),
                'filter_items_list' => __('Mannschafts-Liste filtern'),
                'items_list_navigation' => __('Navigation der Mannschafts-Liste'),
                'items_list' => __('Mannschafts-Liste'),
                'attributes' => __('Mannschafts-Eigenschaften'),
                'name_admin_bar' => __('Mannschaft'),
                'item_published' => __('Mannschaft veröffentlicht'),
                'item_published_privately' => __('Mannschaft privat veröffentlicht.'),
                'item_reverted_to_draft' => __('Mannschaft auf Entwurf zurückgesetzt.'),
                'item_scheduled' => __('Mannschaft geplant'),
                'item_updated' => __('Mannschaft aktualisiert.'),
                'parent_item_colon' => __('Übergeordnete Mannschaft'),
            ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array('slug' => 'mannschaft'),
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-groups',
            'supports' => array('title', 'author', 'revisions'),
            'taxonomies' => array('category' ),
        )
    );

    /* Termin(e) (sic) - NOT USED YET - there is an ACF group, but also not used */
    /*
    register_post_type(
        'termine',
        // CPT Options
        array(
            'labels' => array(
                'name' => __('Spieltermine'),
                'singular_name' => __('Spieltermin'),
                'menu_name' => __('Spieltermine'),
                'all_items' => __('Alle Spieltermine'),
                'add_new' => __('Neu hinzufügen'),
                'add_new_item' => __('Neuen Spieltermin hinzufügen'),
                'edit_item' => __('Spieltermin bearbeiten'),
                'new_item' => __('Spieltermin neu hinzufügen'),
                'view_item' => __('Spieltermin anzeigen'),
                'view_items' => __('Spieltermine anzeigen'),
                'search_items' => __('Spieltermine durchsuchen'),
                'not_found' => __('Keine Spieltermine gefunden'),
                'not_found_in_trash' => __('Keine Spieltermine im Papierkorb gefunden'),
                'parent' => __('Übergeordneter Spieltermin'),
                'featured_image' => __('Beitragsbild für diesen Spieltermin'),
                'set_featured_image' => __('Beitragsbild für diesen Spieltermin festlegen'),
                'remove_featured_image' => __('Beitragsbild von diesem Spieltermin entfernen'),
                'use_featured_image' => __('Als Beitragsbild für diesen Spieltermin verwenden'),
                'archives' => __('Termin-Archiv'),
                'insert_into_item' => __('In Spieltermin einfügen'),
                'uploaded_to_this_item' => __('Zu diesem Spieltermin hochladen'),
                'filter_items_list' => __('Spieltermin-Liste filtern'),
                'items_list_navigation' => __('Navigation der Spieltermin-Liste'),
                'items_list' => __('Spieltermin-Liste'),
                'attributes' => __('Termin-Eigenschaften'),
                'name_admin_bar' => __('Spieltermin'),
                'item_published' => __('Spieltermin veröffentlicht'),
                'item_published_privately' => __('Spieltermin privat veröffentlicht.'),
                'item_reverted_to_draft' => __('Spieltermin auf Entwurf zurückgesetzt.'),
                'item_scheduled' => __('Spieltermin geplant'),
                'item_updated' => __('Spieltermin aktualisiert.'),
                'parent_item_colon' => __('Übergeordneter Spieltermin'),
            ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array('slug' => 'termine'),
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-calendar-alt',
            'supports' => array('title', 'author', 'revisions'),
            'taxonomies' => array('category' ),

        )
    );
*/
    /* Trainingsplan */
    register_post_type(
        'trainingsplan',
        array(
            'labels' => array(
                'name' => __('Trainingspläne'),
                'singular_name' => __('Trainingsplan'),
                'menu_name' => __('Trainingspläne'),
                'all_items' => __('Alle Trainingspläne'),
                'add_new' => __('Neu hinzufügen'),
                'add_new_item' => __('Neuen Trainingsplan hinzufügen'),
                'edit_item' => __('Trainingsplan bearbeiten'),
                'new_item' => __('Trainingsplan neu hinzufügen'),
                'view_item' => __('Trainingsplan anzeigen'),
                'view_items' => __('Trainingspläne anzeigen'),
                'search_items' => __('Trainingspläne durchsuchen'),
                'not_found' => __('Keine Trainingspläne gefunden'),
                'not_found_in_trash' => __('Keine Trainingspläne im Papierkorb gefunden'),
                'parent' => __('Übergeordneter Trainingsplan'),
                'featured_image' => __('Beitragsbild für diesen Trainingsplan'),
                'set_featured_image' => __('Beitragsbild für diesen Trainingsplan festlegen'),
                'remove_featured_image' => __('Beitragsbild von diesem Trainingsplan entfernen'),
                'use_featured_image' => __('Als Beitragsbild für diesen Trainingsplan verwenden'),
                'archives' => __('Trainingsplan-Archiv'),
                'insert_into_item' => __('In Trainingsplan einfügen'),
                'uploaded_to_this_item' => __('Zu diesem Trainingsplan hochladen'),
                'filter_items_list' => __('Trainingsplan-Liste filtern'),
                'items_list_navigation' => __('Navigation der Trainingsplan-Liste'),
                'items_list' => __('Trainingsplan-Liste'),
                'attributes' => __('Trainingsplan-Eigenschaften'),
                'name_admin_bar' => __('Trainingsplan'),
                'item_published' => __('Trainingsplan veröffentlicht'),
                'item_published_privately' => __('Trainingsplan privat veröffentlicht.'),
                'item_reverted_to_draft' => __('Trainingsplan auf Entwurf zurückgesetzt.'),
                'item_scheduled' => __('Trainingsplan geplant'),
                'item_updated' => __('Trainingsplan aktualisiert.'),
                'parent_item_colon' => __('Übergeordneter Trainingsplan'),
            ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array('slug' => 'trainingsplan'),
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-editor-table',
            'supports' => array('title', 'author', 'revisions'),
            'taxonomies' => array('category' ),
            'publicly_queryable'  => false,   // no single display, no search, no permalink
        )
    );

    /* Sponsor */
    register_post_type(
        'sponsor',
        array(
            'labels' => array(
                'name' => __('Sponsoren'),
                'singular_name' => __('Sponsor'),
                'menu_name' => __('Sponsoren'),
                'all_items' => __('Alle Sponsoren'),
                'add_new' => __('Neu hinzufügen'),
                'add_new_item' => __('Neuen Sponsor hinzufügen'),
                'edit_item' => __('Sponsor bearbeiten'),
                'new_item' => __('Sponsor neu hinzufügen'),
                'view_item' => __('Sponsor anzeigen'),
                'view_items' => __('Sponsoren anzeigen'),
                'search_items' => __('Sponsoren durchsuchen'),
                'not_found' => __('Keine Sponsoren gefunden'),
                'not_found_in_trash' => __('Keine Sponsoren im Papierkorb gefunden'),
                'parent' => __('Übergeordneter Sponsor'),
                'featured_image' => __('Beitragsbild für diesen Sponsor'),
                'set_featured_image' => __('Beitragsbild für diesen Sponsor festlegen'),
                'remove_featured_image' => __('Beitragsbild von diesem Sponsor entfernen'),
                'use_featured_image' => __('Als Beitragsbild für diesen Sponsor verwenden'),
                'archives' => __('Sponsor-Archiv'),
                'insert_into_item' => __('In Sponsor einfügen'),
                'uploaded_to_this_item' => __('Zu diesem Sponsor hochladen'),
                'filter_items_list' => __('Sponsor-Liste filtern'),
                'items_list_navigation' => __('Navigation der Sponsor-Liste'),
                'items_list' => __('Sponsor-Liste'),
                'attributes' => __('Sponsor-Eigenschaften'),
                'name_admin_bar' => __('Sponsor'),
                'item_published' => __('Sponsor veröffentlicht'),
                'item_published_privately' => __('Sponsor privat veröffentlicht.'),
                'item_reverted_to_draft' => __('Sponsor auf Entwurf zurückgesetzt.'),
                'item_scheduled' => __('Sponsor geplant'),
                'item_updated' => __('Sponsor aktualisiert.'),
                'parent_item_colon' => __('Übergeordneter Sponsor'),

            ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array('slug' => 'sponsoren'),
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-money-alt',
            'supports' => array('title', 'author', 'revisions'),
            'publicly_queryable'  => false,   // no single display, no search, no permalink
        )
    );
}
add_action('init', 'create_swk_posttypes');
 
 
function swk_change_title_text($title) {
    $screen = get_current_screen();

    if ('spieler' == $screen->post_type) {
        $title = 'Names des/der neue:n Spieler:in';
    } elseif ('mannschaft' == $screen->post_type) {
        $title = 'Name der neuen Mannschaft';
    } elseif ('termine' == $screen->post_type) {
        $title = 'Titel des neuen Termins';
    } elseif ('trainingsplan' == $screen->post_type) {
        $title = 'Titel des neuen Trainingsplans';
    } elseif ('sponsor' == $screen->post_type) {
        $title = 'Name des neuen Sponsors';
    }
    return $title;
}
add_filter('enter_title_here', 'swk_change_title_text');

function sort_alphabetically($query) {
	if ( $query->is_archive() && $query->is_main_query() ) { 
        $pt = get_query_var( 'post_type' );
        if ( 'spieler' == $pt || 'mannschaft' == $pt || "sponsor" == $pt || "trainingsplan" == $pt ) { 
          $query->set( 'order', 'ASC' );
          $query->set( 'orderby', 'title' );
        };
      };
}
add_action( 'pre_get_posts', 'sort_alphabetically');

