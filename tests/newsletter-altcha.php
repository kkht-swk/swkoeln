<?php
/** Standalone verification tests: php tests/newsletter-altcha.php (no WordPress/database/mail). */

require dirname(__DIR__) . '/vendor/autoload.php';

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;

$tickets = [];
function add_action(...$args) {}
function wp_salt($scheme) { return 'test-only-secret'; }
function add_option($name, $value, $deprecated = '', $autoload = null) {
    global $tickets;
    if (isset($tickets[$name])) return false;
    $tickets[$name] = $value;
    return true;
}
function delete_option($name) {
    global $tickets;
    if (!isset($tickets[$name])) return false;
    unset($tickets[$name]);
    return true;
}

require dirname(__DIR__) . '/newsletter-altcha.php';

function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: $message\n";
}
function solve($challenge): Payload {
    $solution = swk_newsletter_altcha()->solveChallenge(new SolveChallengeOptions(
        algorithm: new Pbkdf2(), challenge: $challenge,
    ));
    if ($solution === null) throw new RuntimeException('Could not solve test challenge.');
    return new Payload($challenge, $solution);
}

foreach ([null, '', [], 'not-base64!', base64_encode('{}'), str_repeat('x', 8193)] as $bad) {
    check(!swk_verify_newsletter_altcha($bad), 'Reject malformed/missing payload ' . get_debug_type($bad));
}

$challenge = swk_create_newsletter_altcha_challenge();
$payload = solve($challenge);
$forged = $payload->toArray();
$forged['challenge']['signature'] = str_repeat('0', 64);
check(!swk_verify_newsletter_altcha(base64_encode(json_encode($forged))), 'Reject forged signature');

$badSolution = $payload->toArray();
$badSolution['solution']['derivedKey'] = str_repeat('0', 64);
check(!swk_verify_newsletter_altcha(base64_encode(json_encode($badSolution))), 'Reject incorrect proof');
check(swk_verify_newsletter_altcha($payload->toBase64()), 'Accept genuine proof after invalid attempts');
check(!swk_verify_newsletter_altcha($payload->toBase64()), 'Reject replay of consumed proof');

$expired = swk_newsletter_altcha()->createChallenge(new CreateChallengeOptions(
    algorithm: new Pbkdf2(), cost: 1, counter: 1, expiresAt: time() - 1,
));
add_option('swk_nl_altcha_' . $expired->signature, time() - 1);
check(!swk_verify_newsletter_altcha(solve($expired)->toBase64()), 'Reject expired signed proof');

$unissued = swk_newsletter_altcha()->createChallenge(new CreateChallengeOptions(
    algorithm: new Pbkdf2(), cost: 1, counter: 1, expiresAt: time() + 600,
));
check(!swk_verify_newsletter_altcha(solve($unissued)->toBase64()), 'Reject proof without an issued ticket');

// Exercise the real request handler; constructing the mailer is our stopping point.
class NewsletterTestRedirect extends RuntimeException {}
class NewsletterTestMailer {
    public function __construct() { throw new RuntimeException('reached-mailer'); }
}
class_alias(NewsletterTestMailer::class, 'AcyMailing\\Classes\\UserClass');
define('WP_PLUGIN_DIR', __DIR__ . '/fixtures');
function swk_log(...$args) {}
function wp_verify_nonce($nonce, $action) { return $nonce === 'valid'; }
function wp_unslash($value) { return stripslashes($value); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL); }
function home_url() { return 'https://example.org'; }
function wp_safe_redirect($location, $status) { throw new NewsletterTestRedirect($location); }
function apply_filters($name, $value, ...$args) { return $value; }
require dirname(__DIR__) . '/nlp.php';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_POST = [
    'nlcmd' => 'subscribe', 'nl_register_nonce' => 'valid', 'nlreason' => '',
    'nlname' => 'Jane Doe', 'nlemail' => 'jane@example.org', 'nlconsent' => '1',
];
function submit($request): string {
    $_POST = $request;
    try {
        process_nl_form();
    } catch (NewsletterTestRedirect $e) {
        return substr($e->getMessage(), strpos($e->getMessage(), 'result=') + 7);
    } catch (RuntimeException $e) {
        if ($e->getMessage() === 'reached-mailer') return 'reached-mailer';
        throw $e;
    }
    throw new RuntimeException('Unexpected handler completion.');
}
$base = $_POST;
check(submit($base) === 'error_subscribe-altcha', 'Handler blocks missing proof before mailer');
check(submit(array_replace($base, ['nlconsent' => '0'])) === 'error_subscribe-consent', 'Handler requires server-side consent');
check(submit(array_replace($base, ['nlemail' => 'bad'])) === 'error_subscribe-invalidemail', 'Handler rejects invalid email before mailer');
check(submit(array_replace($base, ['nlname' => []])) === 'error_subscribe-incomplete', 'Handler rejects array inputs before mailer');
$valid = array_replace($base, ['altcha' => solve(swk_create_newsletter_altcha_challenge())->toBase64()]);
check(submit($valid) === 'reached-mailer', 'Handler allows valid registration to reach mailer');
check(submit($valid) === 'error_subscribe-altcha', 'Handler rejects replay before mailer');
