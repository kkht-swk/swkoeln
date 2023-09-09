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

// load all sponsors - needed in footer
$args = array(
    'post_type' => 'sponsor',
    'posts_per_page' => -1,
    'orderby' => array(
        'date' => 'DESC'
));
$context['sponsoren'] = Timber::get_posts( $args );

$action = $_REQUEST['action'];


if(!include_once(WP_PLUGIN_DIR.DIRECTORY_SEPARATOR.'acymailing'.DIRECTORY_SEPARATOR.'back'.DIRECTORY_SEPARATOR.'helpers'.DIRECTORY_SEPARATOR.'helper.php')){
    echo 'This code can not work without the AcyMailing Component';
    return false;
}

use AcyMailing\Classes\ListClass;
use AcyMailing\Classes\UserClass;

$userClass = new UserClass();
$listClass = new ListClass();

/*

// create user
$newUser = new stdClass();
$newUser->email = 'jrathert@schaelsick.de';
$newUser->name = 'Jo Schäl'; // this information is optional
$userClass->sendConf = true; // Or false if you don't want a confirmation email to be sent
$userId = $userClass->save($newUser); // this function will return you the ID of the user inserted in the AcyMailing table

$userClass->subscribe($userId, 1, true, true);
$context['uid'] = $userId;
$action = $nlList->name . ": " . $nlList->description;
//var_dump($myList);

*/
 
if ("subscribe" == $action) {
    $usrname = $_POST['nl_name'];
    $usrmail = $_POST['nl_email'];
    $incomplete = empty($usrname) || empty($usrmail);

    if (! $incomplete) {
        $usr = $userClass->getOneByEmail($usrmail);
        $subscribeTo = [ 1 ];

        if (is_null($usr)) {
            $newUser = new stdClass();
            $newUser->name = $usrname;
            $newUser->email = $usrmail;
            $userClass->sendConf = true; // Or false if you don't want a confirmation email to be sent
            $userId = $userClass->save($newUser); // this function will return you the ID of the user inserted in the AcyMailing table

            $userClass->subscribe($userId, $subscribeTo, true, true);
            $context['result'] = "Danke für die Bestellung unseres Newsletters - bitte noch per Email bestätigen, dann geht es bald los!";
        }
        else {
            $userSubscriptions = $userClass->getSubscriptionStatus($usr->id);
            var_dump($userSubscriptions);
            if ($usr->confirmed && array_key_exists(1, $userSubscriptions)) {
                $info = $userSubscriptions[1];
                if ($info->status == "1") {
                    $context['result'] = "Danke für die Bestellung des Newsletters. Die EMail-Adresse ist jedoch bereits für den Newsletter registriert. Sollten keine Mails von uns ankommen, ggf. im Spam schauen. Wenn da auch nichts ist, bitte direkt beim <a href='mailto:newsletter@kkht.de'>Newsletter-Team</a> melden.";
                }
                else {
                    $userClass->subscribe($usr->id, $subscribeTo, true, true);
                    $context['result'] = "Danke für die Bestellung des Newsletters. Die EMail-Adresse ist bereits für das System registriert. Wir aktivieren den Newsletter.";
                }
            } 
            else {
                $userClass->sendConf = true; // Or false if you don't want a confirmation email to be sent
                $userClass->subscribe($user->id, $subscribeTo, true, true);
                $context['result'] = "Das Newsletter-Abo ist reaktiviert - bitte noch per Email bestätigen, dann geht es bald los!";
            }
        }
    }
} 
else if ("confirm" == $action) {
    $userId = $_REQUEST['nlId'];
    $userKey = $_REQUEST['nlKey'];
    $incomplete = empty($userId) || empty($userKey);

    if (! $incomplete) {
        $user = $userClass->getOneById($userId);
        if (empty($user)) {
            // $context['result'] = "User '$userId' does not exist";
        }
        else if ($user->key != $userKey) {
            // $context['result'] = "Keys '$user->key' and '$userKey' do not match";
        }
        else {
            if ($user->confirmed) {
                $context['result'] = "Das Newsletter-Abo ist bereits bestätigt - viel Spaß damit!";
            } 
            else {
                $userClass->confirm($userId);
                $context['result'] = "Danke für die Bestätigung des Newsletter-Abonnements - viel Spaß damit!";
            }
        }
  
    }
}
else if ("unsubscribe" == $action) {
    $userId = $_REQUEST['nlId'];
    $userKey = $_REQUEST['nlKey'];
    $incomplete = empty($userId) || empty($userKey);

    if (! $incomplete) {

        $user = $userClass->getOneById($userId);
        if (empty($user)) {
            $context['result'] = "Die Abmeldung vom Newsletter ist bereits erfolgt - auf Wiedersehen!";
        }
        else if ($user->key != $userKey) {
            // $context['result'] = "Keys '$user->key' and '$userKey' do not match";
        }
        else {
            $unsubscribeTo = [ 1 ];
            $userSubscriptions = $userClass->getSubscriptionStatus($user->id);
            if (array_key_exists(1, $userSubscriptions)) {
                $userClass->unsubscribe($userId, $unsubscribeTo);
                $userClass->delete($userId);
                $context['result'] = "Die Abmeldung vom Newsletter war erfolgreich - auf Wiedersehen!";
            }
            else {
                // does not really work yet, as userSubscritons seem ta have a status as well!?
                $context['result'] = "Die Abmeldung vom Newsletter ist bereits erfolgt - auf Wiedersehen!";
            }
        } 
    }
}
// else if ("delete" == $action) {
//     $userId = $_REQUEST['nlId'];
//     $userKey = $_REQUEST['nlKey'];
//     $incomplete = empty($userId) || empty($userKey);

//     if ($incomplete) {
//         $context['result'] = "Keine Parameter!";
//     }
//     else {
//         $user = $userClass->getOneById($userId);
//         if (empty($user)) {
//             $context['result'] = "User '$userId' does not exist";
//         }
//         else if ($user->key != $userKey) {
//             $context['result'] = "Keys '$user->key' and '$userKey' do not match";
//         }
//         else {
//             $userClass->delete($userId);
//             $context['result'] = "Benutzer wurde aus dem Newsletter-System gelöscht";
//         }
//     }
// }
else {
    // should not happen, show form
    // $context['result'] = "Should not happen";
}

$context['action'] = $action;


Timber::render( array( 'page-newsletter.twig' ), $context );
