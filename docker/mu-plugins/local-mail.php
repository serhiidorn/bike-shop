<?php
/**
 * Plugin Name: Local mail
 * Description: Sends all letters to the Mailpit container, http://localhost:8102. Nothing leaves the computer.
 */

add_action('phpmailer_init', static function ($mailer): void {
    if ($host = getenv('SMTP_HOST')) {
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = 1025;
        $mailer->SMTPAuth = false;
        $mailer->SMTPAutoTLS = false;
    }
});
