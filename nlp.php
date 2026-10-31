<?php

/* https://wpmudev.com/blog/handling-form-submissions/ */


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
function shortenString(?string $str, int $maxLength = 80) {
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

    // Check first if the name is empty or too long or includes "test" as a single word (ignoring case)
    if ($s === '' || strlen($s) > 100 || preg_match('/(?<!\S)test(?!\S)/i', $s)) {
        return false;
    }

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
function redirect_and_die(?string $param = null, $logit = false)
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


function is_valid_string_param(array $arr, string $key): bool 
{
    return isset($arr[$key]) && is_string($arr[$key]);
}

function get_mandatory_string(array $arr, string $key): string 
{
    if (is_valid_string_param($arr, $key)) {
        return trim(wp_unslash($arr[$key]));
    } 
    else {
        return '';
    }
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
    // When the user has filled the form, we get a POST request and need to register the user (if all data is valid)
    // Otherwise, we get a GET request (e.g., if the user clicked on the confirmation link in the email, or the unsubscribe 
    // link in every mail we send)
    // We want to process both properly, therefore we simply store data in $the_request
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
    if (! is_valid_string_param($the_request, 'nlcmd') || $the_request['nlcmd'] === '' ) {
        swk_log("process_nl_form called without proper nlcmd parameter - invalid");
        redirect_and_die("error_no_cmd");
    }

    $command = $the_request['nlcmd'];
    if (!in_array($command, ['subscribe', 'resubscribe', 'confirm', 'unsubscribe', /* 'delete' */], true)) {
        swk_log("process_nl_form called with unknown command - invalid");
        redirect_and_die("error_invalid_cmd");
    }

    if ($is_post) {
        // form was submitted, check for the nonce and honeypot

        if (! is_valid_string_param($the_request, 'nl_register_nonce') ) {
            swk_log("process_nl_form called without nonce - invalid");
            redirect_and_die("error_no_nonce");
        }

        // Nonce check
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($the_request['nl_register_nonce'])), 'nl_register_submit')) {
            swk_log("process_nl_form called with invalid nonce - invalid");
            redirect_and_die("error_invalid_nonce");
        }

        // Honeypot: must be present and exactly an empty string.
        if (! is_valid_string_param($the_request, 'nlreason') || $the_request['nlreason'] !== '') {
            swk_log("process_nl_form: missing, malformed, or filled nlreason - suspected bot");
            redirect_and_die("error_bot-no-nlreason", true);
        }
    }

    if (!$is_post && ($command == "subscribe")) {
        // subscribe must be POST
        swk_log("process_nl_form called with GET request for subscribe command - invalid");
        redirect_and_die("error_invalid_method");
    }

    swk_log("process_nl_form starts processing command '{$command}' from " . ($is_post ? 'POST' : 'GET') . " request");

    // ok, we want to work with AcyMailing, so we load the plugin
    /* https://docs.acymailing.com/developers/custom-script-using-our-code#load-the-acymailing-library */
    $initFile = WP_PLUGIN_DIR . '/acymailing/back/Core/init.php';
    if (!is_readable($initFile)) {
        swk_log('Newsletter request failed: AcyMailing library unavailable.');
        redirect_and_die("nl-service-unavailable", true);
    }
    require_once $initFile;

    if (!class_exists(\AcyMailing\Classes\UserClass::class)) {
        swk_log('Newsletter request failed: AcyMailing UserClass unavailable.');
        redirect_and_die("nl-service-unavailable", true);
    }

    $userClass = new \AcyMailing\Classes\UserClass();    
    $userClass->sendConf = true;        // send confirmation...
    $userClass->forceConfAdmin = true;  // ... even if it is admin user 

    $nl_list_id = 1;

    if ("subscribe" === $command) {
        // TODO: Neu anmelden Link darf nicht subscribe sein, sondern "resubscribe"
        $username = get_mandatory_string($the_request, 'nlname');
        $usermail = get_mandatory_string($the_request, 'nlemail');
        $invalidname = ! looksLikePersonNameLenient($username);
        $invalidemail = ($usermail === '' || strlen($usermail) > 254 || !is_email($usermail));

        $hasreferrer = isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER']);

        if (!$hasreferrer) {
            // if there is no referrer, this is most likely a bot - log and fail immediately
            swk_log("process_nl_form subscribe command called without referrer (most likely bot) - invalid");
            redirect_and_die("error_bot-no-referrer", true);
        } elseif ($invalidname) {
            swk_log("process_nl_form subscribe command called with invalid name - invalid");
            redirect_and_die("error_subscribe-invalidname", true);
        } elseif ($invalidemail) {
            swk_log("process_nl_form subscribe command called with invalid email - invalid");
            redirect_and_die("error_subscribe-invalidemail", true);
        } else {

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
                    'user-agent' => shortenString($_SERVER['HTTP_USER_AGENT'] ?? null),
                    'referrer' => shortenString($_SERVER['HTTP_REFERER'] ?? null),
                    '_occasionsID' => 'nl-subscription'
                ],
                'info'
            );

            $user = $userClass->getOneByEmail($usermail);

            if (is_null($user)) {
                // new subscription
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

                    // The user is already confirmed, we assume this is correct and just check whether we can reactivate a subscription

                    if ($validSubscription) {
                        // nothing to do, user is confirmed and has a subscription - we do not want doule entries
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} already has a valid subscription to list {$nl_list_id}");
                        redirect_and_die("subscribe-alreadysubscribed");
                    } else {
                        // user is confirmed already, but for some reason has no subscription any more
                        // we do not add the user of course, but subscribe again
                        // TODO: does not work yet - subscribed, but not confirmed user who registers again is getting here?
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} reactivated subscription to list {$nl_list_id}");
                        redirect_and_die("subscribe-reactivated");
                    }
                } else {
                    if ($validSubscription) {
                        // subscribed, but confirmation pending - we send the mail again
                        $userClass->sendConfirmation($user->id);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} has a valid subscription to list {$nl_list_id} but confirmation is pending");
                        redirect_and_die("subscribe-notconfirmed");
                    } else {
                        // not confirmed, no more subscribed - we reactivate and subscribe
                        $userClass->subscribe($user->id, [$nl_list_id], true, true);
                        $userClass->sendConfirmation($user->id);
                        swk_log("process_nl_form subscribe command: user with ID {$user->id} is not confirmed and has been resubscribed to list {$nl_list_id}");
                        redirect_and_die("subscribe-resubscribe");
                    }
                }
            }
        }
    } else {
        // just FYI: most likely a GET request
        $userId = filter_var(                                                                                                                                                                                         
            get_mandatory_string($the_request, 'nlid'),                                                                                                                                                               
            FILTER_VALIDATE_INT,                                                                                                                                                                                      
            ['options' => [                                                                                                                                                                                           
                'min_range' => 1,                                                                                                                                                                                     
                'max_range' => 2147483647,                                                                                                                                                                            
            ]]                                                                                                                                                                                                        
        );                                                                                                                                                                                                                                                                                                                                                                                                                               
        if ($userId === false) {                                                                                                                                                                                      
            redirect_and_die('error_invalid-userid');                                                                                                                                                                 
        }                        
        $userKey = get_mandatory_string($the_request, 'nlkey');
        $incomplete = ($userId === '' || $userKey === '');

        if ($incomplete) {
            swk_log("process_nl_form {$command} command called with incomplete data - invalid");
            redirect_and_die("error_{$command}-incomplete");
        }


        $user = $userClass->getOneById($userId);
        if (is_null($user)) {
            // user has been deleted - we need to ask to re-register
            swk_log("process_nl_form {$command} command called for non-existent user with ID {$userId} - invalid");
            redirect_and_die("error_{$command}-nouser");
        } else if ($user->key !== $userKey) {
            // the email might be too old containing an old ID - ask to re-register
            swk_log("process_nl_form {$command} command called with invalid key for user with ID {$user->id} - invalid");
            redirect_and_die("error_{$command}-invalidkey");
        }


        if ("resubscribe" === $command) {
            // user received the unsubscription email, but clicks on the link to resubscribe
            // => just reactivate the subscriptions
            $userClass->subscribe($user->id, [$nl_list_id], true, true);
            swk_log("process_nl_form resubscribe command: user with ID {$user->id} has been resubscribed to list {$nl_list_id}");
            redirect_and_die("resubscribe-success");
        } else if ("confirm" === $command) {
            // user received the confirmation email and clicked the link to confirm
            // => confirm the user - and if already confirmed, reactivate the subscription if needed
            $user = $userClass->getAllUserFields($user);
            if (!isset($user->confirmed) || $user->confirmed == 0) {
                // not yet confirmed, let's do it
                $userClass->confirm($user->id);
                // $listClass->sendWelcome($user->id, [$nl_list_id], true);
                swk_log("process_nl_form confirm command: user with ID {$user->id} has confirmed subscription to list {$nl_list_id}");
                redirect_and_die("confirm-success");
            } else { 
                // already confirmed, but let us check if the subscription is active
                $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
                if ($validSubscription) {
                    // yes it is
                    swk_log("process_nl_form confirm command: user with ID {$user->id} has already confirmed subscription to list {$nl_list_id}");
                    redirect_and_die("confirm-alreadydone");
                } else {
                    // no it is not, let us reactivate the subsciption
                    $userClass->subscribe($user->id, [$nl_list_id], true, true);
                    swk_log("process_nl_form confirm command: user with ID {$user->id} is already confirmed and has been resubscribed to list {$nl_list_id}");
                    redirect_and_die("confirm-notsubscribed");
                }
            }
        } else if ("unsubscribe" === $command) {
            // user clicked the unsubscribe link in the email
            // => just unsubscribe from the NL
            $validSubscription = !empty($userClass->getSubscriptionStatus($user->id, [$nl_list_id], 1));
            if ($validSubscription) {
                $userClass->unsubscribe($user->id, [$nl_list_id]);
                // $listClass->sendUnsubscribe($user->id, [$nl_list_id]);
                swk_log("process_nl_form unsubscribe command: user with ID {$user->id} has unsubscribed from list {$nl_list_id}");
                redirect_and_die("unsubscribe-success");
            } else {
                // user exists and has not active subscription -> nothing to do
                // $context['result'] = "Die Abmeldung vom Newsletter ist bereits erfolgt - auf Wiedersehen!";
                swk_log("process_nl_form unsubscribe command: user with ID {$user->id} is not subscribed to list {$nl_list_id}");
                redirect_and_die("unsubscribe-alreadydone");
            }
        } else if ("delete" === $command) {
            // $userClass->delete($user->id);
            redirect_and_die("delete-success");
        }
    }    
}

// add_action('admin_post_swknl', 'process_nl_form');
// add_action('admin_post_nopriv_swknl', 'process_nl_form');

/**
 * Process the newsletter form submission based on the command specified in the request.
 */
function swk_form_processor()
{
    if (isset($_REQUEST['action'])&& is_string($_REQUEST['action']) && $_REQUEST['action'] === 'swknl' && isset($_REQUEST['nlcmd']) && !isset($_REQUEST['result'])) {
        process_nl_form();
    }
}

add_action('init', 'swk_form_processor');
