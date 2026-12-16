<?php
/**
 * Plugin Name: Mailpit (local development)
 * Description: Routes all outgoing mail to the Mailpit container (inbox at http://localhost:8025).
 */

add_action('phpmailer_init', function ($phpmailer) {
	$phpmailer->isSMTP();
	$phpmailer->Host = 'mailpit';
	$phpmailer->Port = 1025;
	$phpmailer->SMTPAuth = false;
	$phpmailer->SMTPSecure = '';
	$phpmailer->SMTPAutoTLS = false;
});
