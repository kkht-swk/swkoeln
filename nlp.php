<?php

/* https://wpmudev.com/blog/handling-form-submissions/ */

/* https://docs.acymailing.com/developers/custom-script-using-our-code#load-the-acymailing-library */
$ds = DIRECTORY_SEPARATOR;
$initFile = WP_PLUGIN_DIR . $ds .'acymailing' . $ds . 'back' . $ds . 'Core' . $ds . 'init.php';
if (!include_once($initFile)) {
    echo 'This code can not work without the AcyMailing plugin';
    return false;
}

define('REDIR_LOCATION', "/klub/newsletter");


// Display User IP in WordPress
function get_the_user_ip()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        //check ip from share internet
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        //to check ip is pass from proxy
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return apply_filters('wpb_get_ip', $ip);
}

function shortenString($str, $maxLength = 80) {
    if ($str === null) return "n/a";
    return (strlen($str) > $maxLength)
        ? substr($str, 0, $maxLength - 3) . '...'
        : $str;
}


function looksLikePersonNameLenient(string $s): bool
{
    // Lenient "person-like name" regex (Unicode).

    $particles = '(?:da|de|del|della|der|di|du|dos|das|la|le|lo|van|von|bin|ibn|al|el|y|ter|ten|af|ap|d|l)';

    // Core name piece:
    // - Normal capitalized word  (Jonas)
    // - Mc/Mac forms             (McDonald, MacIntyre)
    // - Single uppercase or lowercase letter only if followed by apostrophe (O', D', d', l')
    $nameCore   = '(?:\p{Lu}\p{Ll}{1,30}|Mc\p{Lu}\p{Ll}+|Mac\p{Lu}\p{Ll}+|\p{Lu}(?=[’\'])|\p{Ll}(?=[’\']))';
    $aposPart   = '(?:[’\']\p{Lu}\p{Ll}{1,30})'; // 'Neill, 'Angelo, ’Diaye
    $hyphenPart = '(?:-\p{Lu}\p{Ll}{1,30}(?:[’\']\p{Lu}\p{Ll}{1,30})?)*';
    $namePiece = $nameCore . '(?:' . $aposPart . ')?' . $hyphenPart;

    $initial   = '\p{Lu}\.'; // J., R., etc.

    // Whole-name pattern
    $re = '/^(?=.{2,100}$)(?:' . $particles . '\s+)*(?:' . $namePiece . '|' . $initial . ')(?:\s+(?:' . $particles . '\s+)*(?:' . $namePiece . '|' . $initial . '))*$/u';

    // now check - remove multiple spaces first
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    if ($s === '') return false;
    // Basic junk guard: no doubled hyphens/apostrophes
    if (preg_match('/[-’\']{2,}/u', $s)) return false;
    return (bool)preg_match($re, $s);
}


function redirect_and_die($param = null, $logit = false)
{
    $redir = REDIR_LOCATION;

    if (!empty($param)) {
        $redir .= "?result=" . $param;
        if ($logit) {
            // log to Simple History, see https://simple-history.com/docs/logging-api/
            apply_filters(
                'simple_history_log',
                'Redirection with parameter \'{param}\' triggered',
                [
                    'param' => $param,
                    '_occasionID' => $param
                ],
                'info'
            );
        }
    }
    wp_safe_redirect(home_url() . $redir, 308);
    exit;
}

function process_nl_form()
{


    $is_post = false;
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET': $the_request = &$_GET; break;
        case 'POST': $the_request = &$_POST; $is_post = true; break;
        default: $the_request = null;
    }

    if (empty($the_request)) {
        redirect_and_die("no_request", true);
    }

    // prevent CSRF attacks - POST requests are only allowed with nlreason set
    if ($is_post && !isset($the_request['nlreason'])) {
        redirect_and_die("bot", true);
    }

    if (!isset($the_request['nlcmd'])) {
        redirect_and_die("no_cmd", true);
    }
    $command = $the_request['nlcmd'];

    if (!$is_post && ($command == "subscribe")) {
        // subscribe must be POST
        redirect_and_die("invalid_method", true);
    }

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
        $invalidname = !($incomplete ? false : looksLikePersonNameLenient($username));
        $hasreferrer = isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER']);

        // log to Simple History, see https://simple-history.com/docs/logging-api/
        apply_filters(
            'simple_history_log',
            'Newsletter {command} request received for [{name} <{email}>] from IP {client_ip} via {cmd}, UA: "{user-agent}", referrer: "{referrer}"',
            [
                'command' => $command,
                'name' => $username,
                'email' => $usermail,
                'client_ip' => get_the_user_ip(),
                'cmd' => $is_post ? 'POST' : 'GET',
                'user-agent' => shortenString($_SERVER['HTTP_USER_AGENT']),
                'referrer' => shortenString($_SERVER['HTTP_REFERER']),
                '_occasionsID' => !$hasreferrer ? 'bot-no-referrer' : ($incomplete ? 'subscribe-incomplete' : ($invalidname ? 'subscribe-invalidname' : $command))
            ],
            'info'
        );

        if (!$hasreferrer) {
            status_header(422);   // Or 404, 500, etc.
            nocache_headers();    // Prevents caching of the error page
            exit;                 // Stop further output if you don’t want to render anything
            // redirect_and_die("bot");
        } elseif ($incomplete) {
            redirect_and_die("subscribe-incomplete");
        } elseif ($invalidname) {
            redirect_and_die("subscribe-invalidname");
        } else {
            $user = $userClass->getOneByEmail($usermail);

            if (is_null($user)) {
                $newUser = new stdClass();
                $newUser->name = $username;
                $newUser->email = $usermail;
                $userId = $userClass->save($newUser);
                $userClass->subscribe($userId, [$nl_list_id], true, true);
                redirect_and_die("subscribe-success");
            } else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));

                if ($user->confirmed == 1) {
                    if ($validSubscription) {
                        // nothing to do
                        redirect_and_die("subscribe-alreadysubscribed");
                    } else {
                        // error_log("JRT: user has NO valid subscription");
                        // TODO: does not work yet - subscribed, but not confirmed user who registers again is getting here?
                        // user confirmed, but subscription not active?  TBD
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        redirect_and_die("subscribe-reactivated");
                    }
                } else {
                    if ($validSubscription) {
                        // subscribed, but confirmation pending
                        $userClass->sendConfirmation($user->id);
                        redirect_and_die("subscribe-notconfirmed");
                    } else {
                        // not confirmed, no more subscribed...
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        $userClass->sendConfirmation($user->id);
                        redirect_and_die("subscribe-resubscribe");
                    }
                }
            }
        }
    } else if ("resubscribe" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);

        if ($incomplete) {
            redirect_and_die("resubscribe-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                // user has been deleted - ask to re-register
                redirect_and_die("resubscribe-nouser");
            } else if ($user->key != $userKey) {
                redirect_and_die("resubscribe-invalidkey");
            } else {
                $userClass->subscribe($user->id, [$nl_list_id], true, true);
                redirect_and_die("resubscribe-success");
            }
        }
    } else if ("confirm" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);

        if ($incomplete) {
            redirect_and_die("confirm-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                redirect_and_die("confirm-nouser");
            } else if ($user->key != $userKey) {
                redirect_and_die("confirm-invalidkey");
            } else {
                $user = $userClass->getAllUserFields($user);
                if (!isset($user->confirmed) || $user->confirmed == 0) {
                    $userClass->confirm($user->id);
                    // $listClass->sendWelcome($user->id, [$nl_list_id], true);
                    redirect_and_die("confirm-success");
                } else { // isset and == 1
                    $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                    if ($validSubscription) {
                        redirect_and_die("confirm-alreadydone");
                    } else {
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        redirect_and_die("confirm-notsubscribed");
                    }
                }
            }
        }
    } else if ("unsubscribe" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);

        if ($incomplete) {
            redirect_and_die("unsubscribe-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                redirect_and_die("unsubscribe-nouser");
            } else if ($user->key != $userKey) {
                redirect_and_die("unsubscribe-invalidkey");
            } else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                if ($validSubscription) {
                    $userClass->unsubscribe($user->id, [$nl_list_id]);
                    // $listClass->sendUnsubscribe($user->id, [$nl_list_id]);
                    redirect_and_die("unsubscribe-success");
                } else {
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
        redirect_and_die("impossible-" . $command, true);
    }
}

// add_action('admin_post_swknl', 'process_nl_form');
// add_action('admin_post_nopriv_swknl', 'process_nl_form');

function swk_form_processor()
{
    if (isset($_REQUEST['action']) && $_REQUEST['action'] == "swknl" && isset($_REQUEST['nlcmd']) && !isset($_REQUEST['result'])) {
        process_nl_form();
    }
}

add_action('init', 'swk_form_processor');
