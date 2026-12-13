<?php
/**
 * Functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 * @link https://github.com/timber/starter-theme
 */

// namespace swkoeln;

use Timber\Timber;

/* **************** Timber initialization ********************************** */

// Initialize Timber. At least try ;-)
$composer_autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($composer_autoload)) {
    require_once $composer_autoload;
    Timber::init();
}


/**
 * This ensures that Timber is loaded and available as a PHP class.
 * If not, it gives an error message to help direct developers on where to activate
 */
if (!class_exists('Timber')) {

    add_action(
        'admin_notices',
        function () {
            echo '<div class="error"><p>Timber not activated. Make sure you activate the plugin in <a href="' . esc_url(admin_url('plugins.php#timber')) . '">' . esc_url(admin_url('plugins.php')) . '</a></p></div>';
        }
    );

    add_filter(
        'template_include',
        function ($template) {
            return get_stylesheet_directory() . '/no-timber.html';
        }
    );
    return;
}

if ( ! function_exists( 'swk_log' ) ) {
	function swk_log(  string $message, array $context = [] ) {
        if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
            return;
        }

        $prefix = '[swkoeln-theme] ';

        if ( $context ) {
            $message .= ' ' . wp_json_encode( $context );
        }

        error_log( $prefix . $message );
    }
}

/**
 * Sets the directories (inside your theme) to find .twig files
 */
Timber::$dirname = array('templates');

/**
 * By default, Timber does NOT autoescape values. Want to enable Twig's autoescape?
 * No prob! Just set this value to true
 */
// Timber::$autoescape = false;


/**
 * We're going to configure our theme inside of a subclass of Timber\Site
 * You can move this to its own file and include here via php's include("MySite.php")
 */
class StarterSite extends \Timber\Site
{
    /** Add timber support. */
    public function __construct()
    {
        add_action('after_setup_theme', array($this, 'theme_supports'));
        add_filter('timber/context', array($this, 'add_to_context'));
        add_filter('timber/twig', array($this, 'add_to_twig'));
        add_action('init', array($this, 'register_post_types'));
        add_action('init', array($this, 'register_taxonomies'));
        parent::__construct();
    }

    /* Theme supports */
    public function theme_supports()
    {
        // Add default posts and comments RSS feed links to head.
        add_theme_support('automatic-feed-links');

        /*
		 * Let WordPress manage the document title.
		 * By adding theme support, we declare that this theme does not use a
		 * hard-coded <title> tag in the document head, and expect WordPress to
		 * provide it for us.
		 */
        add_theme_support('title-tag');

        /*
		 * Enable support for Post Thumbnails on posts and pages.
		 *
		 * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		 */
        add_theme_support('post-thumbnails');

        /*
		 * Switch default core markup for search form, comment form, and comments
		 * to output valid HTML5.
		 */
        add_theme_support(
            'html5',
            array(
                'comment-form',
                'comment-list',
                'gallery',
                'caption',
            )
        );

        /*
		 * Enable support for Post Formats.
		 *
		 * See: https://codex.wordpress.org/Post_Formats
		 */
        add_theme_support(
            'post-formats',
            array(
                'aside',
                'image',
                'video',
                'quote',
                'link',
                'gallery',
                'audio',
            )
        );

        add_theme_support('menus');
    }

    /** This is where you add some context
     *
     * @param array $context context['this'] Being the Twig's {{ this }}.
     */
    public function add_to_context(array $context)
    {
        $context['menu']  = Timber::get_menu("main_menu");
        $context['footer_menu']  = Timber::get_menu("footer_menu");
        $context['top_menu']  = Timber::get_menu("top_menu");
        $context['site']  = $this;
        $context['options'] = acf_get_fields('option');
        return $context;
    }

    /** Example twig filter - 'foo'|myfoo would return 'foo bar!'.
     *
     * @param string $text being 'foo', then returned 'foo bar!'.
     */
    public function myfoo(string $text)
    {
        $text .= ' bar!';
        return $text;
    }

    /** This is where you can add your own functions to twig.
     *
     * @param object $twig get extension.
     */
    public function add_to_twig(\Twig\Environment $twig): \Twig\Environment
    {
        $twig->addExtension(new \Twig\Extension\StringLoaderExtension());
        // $twig->addFilter( new Twig\TwigFilter( 'myfoo', array( $this, 'myfoo' ) ) );
        return $twig;
    }

    /** This is where you can register custom post types. */
    public function register_post_types()
    {
    }
    /** This is where you can register custom taxonomies. */
    public function register_taxonomies()
    {
    }
}

/* load custom types */
// require_once 'swk_cpt.php';

/* load advanced custom field groups and layout */
// require_once 'swk_acf.php';

/* handle newsletter form request */
require_once 'nlp.php';

/* Remove the "post format" (Beitragsformat) selection at new posts */
function swk_remove_post_formats()
{
    remove_theme_support('post-formats');
}
add_action('after_setup_theme', 'swk_remove_post_formats', 11);

/* Register three menu locations */
function register_swk_menus()
{
    /* Hauptmenu */
    register_nav_menu('main_menu', __('Main Menu', 'swkoeln'));
    /* Footer menu, wird am Ende der Seite angezeigt */
    register_nav_menu('footer_menu', __('Footer Menu', 'swkoeln'));
    /* Top Menu, kann oberhalb des Hauptmenus angezeigt werden */
    register_nav_menu('top_menu', __('Top Menu', 'swkoeln'));
}
add_action('after_setup_theme', 'register_swk_menus');

/* Register a button shortcode to be used in editor: [...] */
/* Example: `[button url="http://www.tennis04.com/kkht" target="_blank" size="large"]Zur Anmeldung[/button]` */
function button_shortcode(array $atts, ?string $content = null)
{
    extract(shortcode_atts(array(
        'url' => '#',
        'target' => '',
        'size' => 'medium',
    ), $atts));

    switch ($size) {
        case 'large':
            $class = 'btn-lg px-2';
            break;
        case 'small':
            $class = 'btn-sm px-2';
            break;
        default:
            $class = 'text-end';
    }

    $output = '<a href="' . esc_attr($url) . '" class="btn btn-dark mx-2 textcenter my-2 ' . esc_attr($class) . '" target="' . esc_attr($target) . '">' . do_shortcode($content) . '</a>';

    return $output;
}
add_shortcode('button', 'button_shortcode');

function html_shortcode(array $atts, ?string $content = null)
{
    $output = html_entity_decode(
        $content ?? '',
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    return $output;
}
add_shortcode('html_content', 'html_shortcode');

add_filter('no_texturize_shortcodes', function ($shortcodes) {
    $shortcodes[] = 'html_content';
    return $shortcodes;
});


// Unload Gutenberg-related stylesheets - they are not needed in this template
function remove_block_css()
{
    wp_dequeue_style('wp-block-library'); // Wordpress core
    wp_dequeue_style('wp-block-library-theme'); // Wordpress core
    wp_dequeue_style('wc-block-style'); // WooCommerce
    wp_dequeue_style('storefront-gutenberg-blocks'); // Storefront theme
}
add_action('wp_enqueue_scripts', 'remove_block_css', 100);

/* We do not use posts or comments/trackbacks for now, disable them */
add_action('admin_init', function () {
    // Disable support for comments + trackbacks
    foreach (get_post_types() as $post_type) {
        if (post_type_supports($post_type, 'comments')) {
            remove_post_type_support($post_type, 'comments');
            remove_post_type_support($post_type, 'trackbacks');
        }
    }

    // Close comments on the frontend
    add_filter('comments_open', '__return_false', 20, 2);
    add_filter('pings_open', '__return_false', 20, 2);

    // Hide existing comments
    add_filter('comments_array', '__return_empty_array', 10, 2);
});

add_action('admin_menu', function () {
    remove_menu_page('edit.php');
    remove_menu_page('edit-comments.php');
});

add_action('admin_bar_menu', function ($wp_admin_bar) {
    $wp_admin_bar->remove_node('new-post');
}, 999);




/* Remove feed links as we do not use them anyway */
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'feed_links', 2 );

/* On start page, make sure not to show more than 6 posts and enable paging */
/* TODO: Does this work? offset always initialized to 0 */
function myprefix_query_offset(WP_Query $query)
{

    //Before anything else, make sure this is the right query...
    if (!$query->is_home()) {
        return;
    }

    //First, define your desired offset...
    $offset = 0;

    //Next, determine how many posts per page you want (we'll use WordPress's settings)
    // TODO: shouldn't this be '$ppp = get_option( 'posts_per_page' )' ???
    $ppp = 6;

    //Next, detect and handle pagination...
    if ($query->is_paged) {

        //Manually determine page query offset (offset + current page (minus one) x posts per page)
        $page_offset = $offset + (($query->query_vars['paged'] - 1) * $ppp);

        //Apply adjust page offset
        $query->set('offset', $page_offset);
    } else {

        //This is the first page. Just use the offset...
        $query->set('offset', $offset);
    }
}
add_action('pre_get_posts', 'myprefix_query_offset', 1);

/* Sort custom post types alphabetically by title */
function sort_alphabetically(WP_Query $query) {

    if (!$query->is_main_query()) {
        return;
    }

    $pt = get_query_var( 'post_type' );
    if ( 'spieler' === $pt || 'mannschaft' === $pt || "sponsor" === $pt || "trainingsplan" === $pt ) {
        $query->set( 'order', 'ASC' );
        $query->set( 'orderby', 'title' );
    };
}
add_action( 'pre_get_posts', 'sort_alphabetically');

/**
 * Remove the content editor from ALL pages
 */
function remove_content_editor()
{
    remove_post_type_support('page', 'editor');
    remove_post_type_support('post', 'editor');
}
add_action('admin_head', 'remove_content_editor');


if ( wp_get_environment_type() === 'production' ) {
    // Only allow fields to be edited on development
    add_filter( 'acf/settings/show_admin', '__return_false' );
}

function dequeue_acy_stuff() {
    wp_dequeue_style( 'acy_front_messages_css' );
    wp_dequeue_script('acy_front_messages_js');
}
add_action( 'wp_enqueue_scripts', 'dequeue_acy_stuff', 999 );

new StarterSite();
