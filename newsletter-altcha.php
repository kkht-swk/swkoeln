<?php

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\VerifySolutionOptions;

/** Keep both signatures specific to this form, without another configured secret. */
function swk_newsletter_altcha(): Altcha
{
    return new Altcha(
        hmacSignatureSecret: hash_hmac('sha256', 'newsletter-challenge', wp_salt('auth')),
        hmacKeySignatureSecret: hash_hmac('sha256', 'newsletter-solution', wp_salt('auth')),
    );
}

function swk_create_newsletter_altcha_challenge(): \AltchaOrg\Altcha\Challenge
{
    $expires = time() + 600;
    $challenge = swk_newsletter_altcha()->createChallenge(new CreateChallengeOptions(
        algorithm: new Pbkdf2(),
        cost: 1000,
        counter: random_int(1000, 3000),
        expiresAt: $expires,
    ));
    // Non-autoloaded, one-use tickets. delete_option() atomically consumes a ticket.
    if (!add_option('swk_nl_altcha_' . $challenge->signature, $expires, '', false)) {
        throw new RuntimeException('Could not store newsletter challenge.');
    }
    return $challenge;
}

function swk_newsletter_altcha_challenge()
{
    nocache_headers();
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        wp_send_json_error(null, 405);
    }

    try {
        $challenge = swk_create_newsletter_altcha_challenge();
    } catch (Throwable $e) {
        wp_send_json_error(null, 503);
    }
    wp_send_json($challenge->toArray());
}
add_action('wp_ajax_swk_nl_altcha', 'swk_newsletter_altcha_challenge');
add_action('wp_ajax_nopriv_swk_nl_altcha', 'swk_newsletter_altcha_challenge');

/** Fail closed for malformed, forged, expired, or previously used solutions. */
function swk_verify_newsletter_altcha($payload): bool
{
    if (!is_string($payload) || $payload === '' || strlen($payload) > 8192) {
        return false;
    }

    try {
        $options = new VerifySolutionOptions(payload: $payload, algorithm: new Pbkdf2());
        if (!swk_newsletter_altcha()->verifySolution($options)->verified) {
            return false;
        }
        return delete_option('swk_nl_altcha_' . $options->payload->challenge->signature);
    } catch (Throwable $e) {
        return false;
    }
}

function swk_newsletter_altcha_cleanup()
{
    global $wpdb;
    // Tickets contain only an expiry timestamp, never subscriber data.
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
        $wpdb->esc_like('swk_nl_altcha_') . '%',
        time()
    ));
}
add_action('swk_newsletter_altcha_cleanup', 'swk_newsletter_altcha_cleanup');
add_action('init', function () {
    if (!wp_next_scheduled('swk_newsletter_altcha_cleanup')) {
        wp_schedule_event(time(), 'daily', 'swk_newsletter_altcha_cleanup');
    }
});

add_action('wp_enqueue_scripts', function () {
    $uri = get_template_directory_uri();
    wp_enqueue_script('swk-altcha', $uri . '/js/vendor/altcha/altcha.min.js', [], '3.5.0', true);
    wp_enqueue_script('swk-altcha-de', $uri . '/js/vendor/altcha/de.js', ['swk-altcha'], '3.5.0', true);
    wp_enqueue_script('swk-newsletter', $uri . '/js/newsletter.js', ['swk-altcha-de'], '1.0.0', true);
});
