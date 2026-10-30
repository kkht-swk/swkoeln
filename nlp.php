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

/**
 * Return the IP address of the user.
 * 
 * Try to identify the user's IP address accounting for proxies and shared internet connections.
 * This function is needed for logging to SimpleHistory.
 */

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

/**
 * Shorten a string to a specified maximum length, adding ellipsis if it exceeds that length.
 * 
 * If the input string is null, return "n/a".
 */
function shortenString(string $str, int $maxLength = 80) {
    if ($str === null) return "n/a";
    return (strlen($str) > $maxLength)
        ? substr($str, 0, $maxLength - 3) . '...'
        : $str;
}

/**
 * Check if a string looks like a person's name (lenient).
 * 
 * This function uses a lenient regular expression to check if the input string resembles a person's name.
 * It is needed to prevent abuse of the newsletter subscription form, while still allowing a wide variety of valid names, including international ones with particles, hyphens, apostrophes, etc.
 *
 * @param string $s The string to check.
 * @return bool True if the string looks like a person's name, false otherwise.
 */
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

/**
 * Redirect to the newsletter page with an optional result parameter and log the event if needed.
 *
 * @param string|null $param An optional parameter to include in the redirect URL for indicating the result of the operation.
 * @param bool $logit Whether to log the redirection event using Simple History.
 */
function redirect_and_die($param = null, $logit = false)
{
    $redir = REDIR_LOCATION;

    if (!empty($param)) {
        $redir .= "?result=" . $param;
        if (str_starts_with($param, "error_")) {
            error_log("[swkoeln-theme] Redirection '{$param}' triggered by IP " . get_the_user_ip());
        } 
        else {
            if ($logit) {
                // log to Simple History, see https://simple-history.com/docs/logging-api/
                apply_filters(
                    'simple_history_log',
                    'Redirection \'{param}\' triggered by IP {client_ip}',
                    [
                        'param' => $param,
                        'client_ip' => get_the_user_ip(),
                        '_occasionID' => $param
                    ],
                    'info'
                );
            }       
        }
    }
    wp_safe_redirect(home_url() . $redir, 303);
    exit;
}

function fail_and_die(int $status_code = 400)
{
    status_header($status_code);
    nocache_headers();    // Prevents caching of the error page
    exit;                 // Stop further output if you don’t want to render anything
}

/**
 * Process the newsletter form submission based on the command specified in the request.
 * 
 * This function handles the various commands:
 *   - subscribe/resubscribe
 *   - confirm
 *   - unsubscribe
 * performing the appropriate actions using the AcyMailing library and then redirecting the user with a result parameter indicating the outcome.
 */
function process_nl_form()
{
    $is_post = false;
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET': $the_request = &$_GET; break;
        case 'POST': $the_request = &$_POST; $is_post = true; break;
        default: $the_request = null;
    }

    // if there is no request data at all, something is wrong - redirect with error
    if (empty($the_request)) {
        swk_log("process_nl_form called with empty request data - invalid");
        redirect_and_die("error_no_request");
    }

    // the nlcmd parameter is mandatory for both GET and POST - if not set, we do not know what to do, so redirect with error
    if (!isset($the_request['nlcmd'])) {
        swk_log("process_nl_form called without nlcmd parameter - invalid");
        redirect_and_die("error_no_cmd");
    }

    if ($is_post) {
        // form was submitted

        if (!isset($the_request['nl_register_nonce']) || !is_string($the_request['nl_register_nonce'])) {
            swk_log("process_nl_form called without nonce - invalid");
            redirect_and_die("error_no_nonce");
        }

        // Nonce check
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($the_request['nl_register_nonce'])), 'nl_register_submit')) {
            swk_log("process_nl_form called with invalid nonce - invalid");
            redirect_and_die("error_invalid_nonce");
        }

        // honeypot! - POST requests are only allowed with nlreason set, but needs to be empty
        if (!empty($the_request['nlreason'])) {
            swk_log("process_nl_form called with POST request but without proper nlreason parameter ({$the_request['nlreason']}) - invalid");
            redirect_and_die("error_bot-no-nlreason", true);
        }
    }


    $command = $the_request['nlcmd'];
    $reason = isset($the_request['nlreason']) ? $the_request['nlreason'] : 'n/a';

    if (!$is_post && ($command == "subscribe")) {
        // subscribe must be POST
        swk_log("process_nl_form called with GET request for subscribe command - invalid");
        redirect_and_die("error_invalid_method");
    }

    // Gate every public registration before constructing AcyMailing's mail-sending class.
    if ($command === 'subscribe') {
        if (($the_request['nlconsent'] ?? null) !== '1') {
            redirect_and_die('error_subscribe-consent');
        }
        if (!isset($the_request['nlname'], $the_request['nlemail'])
            || !is_string($the_request['nlname']) || !is_string($the_request['nlemail'])) {
            redirect_and_die('error_subscribe-incomplete');
        }
        $the_request['nlname'] = sanitize_text_field(wp_unslash($the_request['nlname']));
        $the_request['nlemail'] = trim(wp_unslash($the_request['nlemail']));
        if (!is_email($the_request['nlemail'])) {
            redirect_and_die('error_subscribe-invalidemail');
        }
        if (!looksLikePersonNameLenient($the_request['nlname'])) {
            redirect_and_die('error_subscribe-invalidname');
        }
        $payload = $the_request['altcha'] ?? null;
        if (!swk_verify_newsletter_altcha(is_string($payload) ? wp_unslash($payload) : null)) {
            redirect_and_die('error_subscribe-altcha');
        }
    }

    swk_log("process_nl_form starts processing command '{$command}' with reason '{$reason}' from " . ($is_post ? 'POST' : 'GET') . " request");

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
        $occasions_id = !$hasreferrer ? 'bot-no-referrer' : ($incomplete ? 'subscribe-incomplete' : ($invalidname ? 'subscribe-invalidname' : 'subscribe'));

        if (!$hasreferrer) {
            // if there is no referrer, this is most likely a bot - log and fail immediately
            swk_log("process_nl_form subscribe command called without referrer (most likely bot) - invalid");
            redirect_and_die("error_bot-no-referrer", true);
        } elseif ($incomplete) {
            swk_log("process_nl_form subscribe command called with incomplete data - invalid");
            redirect_and_die("error_subscribe-incomplete", true);
        } elseif ($invalidname) {
            swk_log("process_nl_form subscribe command called with invalid name - invalid");
            redirect_and_die("error_subscribe-invalidname", true);
        } else {

            // log to Simple History, see https://simple-history.com/docs/logging-api/
            apply_filters(
                'simple_history_log',
                'Newsletter {command} request received for [{name} <{email}>] from IP {client_ip}, UA: "{user-agent}", referrer: "{referrer}"',
                [
                    'command' => $command,
                    'name' => $username,
                    'email' => $usermail,
                    'client_ip' => get_the_user_ip(),
                    'user-agent' => shortenString($_SERVER['HTTP_USER_AGENT']),
                    'referrer' => shortenString($_SERVER['HTTP_REFERER']),
                    '_occasionsID' => $occasions_id
                ],
                'info'
            );

            $user = $userClass->getOneByEmail($usermail);

            if (is_null($user)) {
                $newUser = new stdClass();
                $newUser->name = $username;
                $newUser->email = $usermail;
                $userId = $userClass->save($newUser);
                $userClass->subscribe($userId, [$nl_list_id], true, true);
                swk_log("process_nl_form subscribe command: new user created with ID {$userId} and subscribed to list {$nl_list_id}");
                redirect_and_die("subscribe-success");
            } else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));

                if ($user->confirmed == 1) {
                    if ($validSubscription) {
                        // nothing to do
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} already has a valid subscription to list {$nl_list_id}");
                        redirect_and_die("subscribe-alreadysubscribed");
                    } else {
                        // error_log("JRT: user has NO valid subscription");
                        // TODO: does not work yet - subscribed, but not confirmed user who registers again is getting here?
                        // user confirmed, but subscription not active?  TBD
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} reactivated subscription to list {$nl_list_id}");
                        redirect_and_die("subscribe-reactivated");
                    }
                } else {
                    if ($validSubscription) {
                        // subscribed, but confirmation pending
                        $userClass->sendConfirmation($user->id);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} has a valid subscription to list {$nl_list_id} but confirmation is pending");
                        redirect_and_die("subscribe-notconfirmed");
                    } else {
                        // not confirmed, no more subscribed...
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        $userClass->sendConfirmation($user->id);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} is not confirmed and has been resubscribed to list {$nl_list_id}");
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
            swk_log("process_nl_form resubscribe command called with incomplete data - invalid");
            redirect_and_die("error_resubscribe-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                // user has been deleted - ask to re-register
                swk_log("process_nl_form resubscribe command called for non-existent user with ID {$userId} - invalid");
                redirect_and_die("error_resubscribe-nouser");
            } else if ($user->key != $userKey) {
                swk_log("process_nl_form resubscribe command called with invalid key for user with ID {$user->id} - invalid");
                redirect_and_die("error_resubscribe-invalidkey");
            } else {
                $userClass->subscribe($user->id, [$nl_list_id], true, true);
                swk_log("process_nl_form resubscribe command: user with ID {$user->id} has been resubscribed to list {$nl_list_id}");
                redirect_and_die("resubscribe-success");
            }
        }
    } else if ("confirm" == $command) {
        $userId = $the_request['nlid'];
        $userKey = $the_request['nlkey'];
        $incomplete = empty($userId) || empty($userKey);

        if ($incomplete) {
            swk_log("process_nl_form confirm command called with incomplete data - invalid");
            redirect_and_die("error_confirm-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                swk_log("process_nl_form confirm command called for non-existent user with ID {$userId} - invalid");
                redirect_and_die("error_confirm-nouser");
            } else if ($user->key != $userKey) {
                swk_log("process_nl_form confirm command called with invalid key for user with ID {$user->id} - invalid");
                redirect_and_die("error_confirm-invalidkey");
            } else {
                $user = $userClass->getAllUserFields($user);
                if (!isset($user->confirmed) || $user->confirmed == 0) {
                    $userClass->confirm($user->id);
                    // $listClass->sendWelcome($user->id, [$nl_list_id], true);
                    swk_log("process_nl_form confirm command: user with ID {$user->id} has confirmed subscription to list {$nl_list_id}");
                    redirect_and_die("confirm-success");
                } else { // isset and == 1
                    $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                    if ($validSubscription) {
                        swk_log("process_nl_form confirm command: user with ID {$user->id} has already confirmed subscription to list {$nl_list_id}");
                        redirect_and_die("confirm-alreadydone");
                    } else {
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        swk_log("process_nl_form confirm command: user with ID {$user->id} is not confirmed and has been resubscribed to list {$nl_list_id}");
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
            swk_log("process_nl_form unsubscribe command called with incomplete data - invalid");
            redirect_and_die("error_unsubscribe-incomplete");
        } else {
            $user = $userClass->getOneById($userId);
            if (empty($user)) {
                swk_log("process_nl_form unsubscribe command called for non-existent user with ID {$userId} - invalid");
                redirect_and_die("error_unsubscribe-nouser");
            } else if ($user->key != $userKey) {
                swk_log("process_nl_form unsubscribe command called with invalid key for user with ID {$user->id} - invalid");
                redirect_and_die("error_unsubscribe-invalidkey");
            } else {
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                if ($validSubscription) {
                    $userClass->unsubscribe($user->id, [$nl_list_id]);
                    // $listClass->sendUnsubscribe($user->id, [$nl_list_id]);
                    swk_log("process_nl_form unsubscribe command: user with ID {$user->id} has unsubscribed from list {$nl_list_id}");
                    redirect_and_die("unsubscribe-success");
                } else {
                    // user exists and has not active subscription -> nothing to do
                    //                    $context['result'] = "Die Abmeldung vom Newsletter ist bereits erfolgt - auf Wiedersehen!";
                    swk_log("process_nl_form unsubscribe command: user with ID {$user->id} is not subscribed to list {$nl_list_id}");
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
        swk_log("process_nl_form called with unknown command '{$command}' - invalid");
        redirect_and_die("error_impossible-cmd-" . $command, true);
    }
}

// add_action('admin_post_swknl', 'process_nl_form');
// add_action('admin_post_nopriv_swknl', 'process_nl_form');

/**
 * Process the newsletter form submission based on the command specified in the request.
 */
function swk_form_processor()
{
    if (isset($_REQUEST['action']) && $_REQUEST['action'] == "swknl" && isset($_REQUEST['nlcmd']) && !isset($_REQUEST['result'])) {
        process_nl_form();

    }
}

add_action('init', 'swk_form_processor');
