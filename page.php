<?php
/**
 * The template for displaying all pages.
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site will use a
 * different template.
 *
 * To generate specific templates for your pages you can use:
 * /mytheme/templates/page-mypage.twig
 * (which will still route through this PHP file)
 * OR
 * /mytheme/page-mypage.php
 * (in which case you'll want to duplicate this file and save to the above path)
 *
 * Methods for TimberHelper can be found in the /lib sub-directory
 *
 * @package  WordPress
 * @subpackage  Timber
 * @since    Timber 0.1
 */

$context = Timber::context();

$timber_post     = new Timber\Post();
$context['post'] = $timber_post;

$args = array(
    // Get post type project
    'post_type' => 'post',
    // Get all posts
    'posts_per_page' => -1,
    // Order by post date
    'orderby' => array(
        'date' => 'DESC'
    ));
    
    $context['posts'] = Timber::get_posts( $args );

$args = array(
    // Get post type project
    'post_type' => 'sponsor',
    // Get all posts
    'posts_per_page' => -1,
    // Order by post date
    'orderby' => array(
        'date' => 'DESC'
    ));
        
    $context['sponsoren'] = Timber::get_posts( $args );

/*try {
ini_set("allow_url_fopen", 1);
$json = file_get_contents('https://api.openweathermap.org/data/2.5/weather?q=Cologne,ger&APPID=ADD_YOUR_OPENWEATHER_KEY_HERE');
$obj = json_decode($json);

$context['random_posts'] = $obj;
} catch (Exception $e) {
    echo 'Exception abgefangen: ',  $e->getMessage(), "\n";
}
*/
foreach($timber_post->get_field('content') as &$contentItem) {

    if($contentItem['acf_fc_layout'] === 'news') {
           if($contentItem['allposts']==false) {
                
                $context['newsPosts'] = Timber::get_posts('cat='.$contentItem['tax']);

           }
           else{
            $context['newsPosts'] = new Timber\PostQuery([
                'post_type' => 'post',
                'posts_per_page' => 9,
                'orderby' => array(
                    'date' => 'DESC'
                )]
        );
           }
           
    }

}


Timber::render( array( 'page-' . $timber_post->post_name . '.twig', 'page.twig' ), $context );
