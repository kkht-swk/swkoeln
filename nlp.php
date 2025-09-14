<?php

/* https://wpmudev.com/blog/handling-form-submissions/ */

if (!include_once(WP_PLUGIN_DIR.DIRECTORY_SEPARATOR.'acymailing'.DIRECTORY_SEPARATOR.'back'.DIRECTORY_SEPARATOR.'helpers'.DIRECTORY_SEPARATOR.'helper.php')){
    echo 'This code can not work without the AcyMailing Component';
    return false;
}

define('REDIR_LOCATION', "/klub/newsletter");

function redirect_and_die($param = null) {
    $redir = REDIR_LOCATION;

    if (!empty($param)) {
        $redir .= "?result=".$param;
    }
    wp_safe_redirect(home_url().$redir, 308);
    exit;
}

function process_nl_form() {


    $is_post = false;
    switch($_SERVER['REQUEST_METHOD'])
    {
    case 'GET': $the_request = &$_GET; break;
    case 'POST': $the_request = &$_POST; $is_post = true; break;
    default: $the_request = null;
    }
    
    if (empty($the_request)) {
        redirect_and_die("no_request");
    }

    // prevent CSRF attacks - POST requests are only allowed with nlreason set
    if ($is_post && !isset($the_request['nlreason'])) {
        redirect_and_die("bot");
    }

    if (!isset($the_request['nlcmd'])) {
        redirect_and_die("no_cmd");
    }
    $command = $the_request['nlcmd'];
 
 //   $listClass = new AcyMailing\Classes\ListClass();
    $userClass = new AcyMailing\Classes\UserClass();
    $userClass->sendConf = true;        // send confirmation...
    $userClass->forceConfAdmin = true;  // ... even if it is admin user 

    $nl_list_id = 1;

    if ("subscribe" == $command) {
        // TODO: Neu anmelden Link darf nicht subscribe sein, sondern "resubscribe"
        $username = $the_request['nlname'];
        $usermail = $the_request['nlemail'];
        $incomplete = empty($username) || empty($usermail);
    
        if ($incomplete) {
            redirect_and_die("subscribe-incomplete");
        }
        else {
            $user = $userClass->getOneByEmail($usermail);

            if (is_null($user)) {
                $newUser = new stdClass();
                $newUser->name = $username;
                $newUser->email = $usermail;
                $userId = $userClass->save($newUser); 
                $userClass->subscribe($userId, [$nl_list_id], true, true);
                redirect_and_die("subscribe-success");
            }    
            else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));

                if ($user->confirmed == 1) {
                    if ($validSubscription) {
                        // nothing to do
                        redirect_and_die("subscribe-alreadysubscribed");
                    } 
                    else {
                        // error_log("JRT: user has NO valid subscription");
                        // TODO: does not work yet - subscribed, but not confirmed user who registers again is getting here?
                        // user confirmed, but subscription not active?  TBD
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        redirect_and_die("subscribe-reactivated");
                    }
                }
                else {
                    if ($validSubscription) {
                        // subscribed, but confirmation pending
                        $userClass->sendConfirmation($user->id);
                        redirect_and_die("subscribe-notconfirmed");
                    } 
                    else {
                        // not confirmed, no more subscribed...
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        $userClass->sendConfirmation($user->id);
                        redirect_and_die("subscribe-resubscribe");
                        }
                }
            }
        }
    } 
    else if ("resubscribe" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);

        if ($incomplete) {
            redirect_and_die("resubscribe-incomplete");
        }
        else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                // user has been deleted - ask to re-register
                redirect_and_die("resubscribe-nouser");
            }
            else if ($user->key != $userKey) {
                redirect_and_die("resubscribe-invalidkey");
            }
            else {
                $userClass->subscribe($user->id, [$nl_list_id], true, true);
                redirect_and_die("resubscribe-success");
            }
        }
    }
    else if ("confirm" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);
    
        if ($incomplete) {
            redirect_and_die("confirm-incomplete");
        }
        else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                redirect_and_die("confirm-nouser");
            }
            else if ($user->key != $userKey) {
                redirect_and_die("confirm-invalidkey");
            }
            else {
                $user = $userClass->getAllUserFields($user);
                if (!isset($user->confirmed) || $user->confirmed == 0) {
                    $userClass->confirm($user->id);
                    // $listClass->sendWelcome($user->id, [$nl_list_id], true);
                    redirect_and_die("confirm-success");
                }
                else { // isset and == 1
                    $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                    if ($validSubscription) {
                        redirect_and_die("confirm-alreadydone");
                    }
                    else {
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        redirect_and_die("confirm-notsubscribed");
                    }
                }
            }
        }
    }
    else if ("unsubscribe" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);
    
        if ($incomplete) {
            redirect_and_die("unsubscribe-incomplete");
        }
        else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                redirect_and_die("unsubscribe-nouser");
            }
            else if ($user->key != $userKey) {
                redirect_and_die("unsubscribe-invalidkey");
            }
            else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                if ($validSubscription) {
                    $userClass->unsubscribe($user->id, [$nl_list_id]);
                    // $listClass->sendUnsubscribe($user->id, [$nl_list_id]);
                    redirect_and_die("unsubscribe-success");
                }
                else {
                    // user exists and has not active subscription -> nothing to do
//                    $context['result'] = "Die Abmeldung vom Newsletter ist bereits erfolgt - auf Wiedersehen!";
                    redirect_and_die("unsubscribe-alreadydone");
                }
            } 
        }
    }
    // else if ("delete" == $command) {
    //     $userId = $the_request['nlid'];
    //     $userKey = $the_request['nlkey'];
    //     $incomplete = empty($userId) || empty($userKey);
    
    //     if ($incomplete) {
    //         redirect_and_die("delete-incomplete");
    //     }
    //     else {
    //         $user = $userClass->getOneById($userId);
    //         if (empty($user)) {
    //             redirect_and_die("delete-nouser");
    //         }
    //         else if ($user->key != $userKey) {
    //             redirect_and_die("delete-invalidkey");
    //         }
    //         else {
    //             $userClass->delete($user->id);
    //             redirect_and_die("delete-success");
    //         }
    //     }
    // }
    else {
        // should not happen, show form
        redirect_and_die("impossible");
    }    
} 

// add_action('admin_post_swknl', 'process_nl_form');
// add_action('admin_post_nopriv_swknl', 'process_nl_form');

function swk_form_processor() {
    if (isset($_REQUEST['action']) && $_REQUEST['action'] == "swknl" && isset($_REQUEST['nlcmd']) && !isset($_REQUEST['result'])) {
        process_nl_form();
    }
}

add_action('init', 'swk_form_processor');
