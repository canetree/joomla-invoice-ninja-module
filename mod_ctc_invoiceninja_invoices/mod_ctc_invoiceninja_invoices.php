<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;

$app  = Factory::getApplication();
$user = $app->getIdentity();

// Only for logged-in users
if ($user->guest) {
    require __DIR__ . '/tmpl/guest.php';
    return;
}

require_once __DIR__ . '/helper.php';

$items = [];
$error = null;
$message = null;

// Handle magic-link action (POST)
if ($params->get('enable_magic_link', '1') === '1' && $app->input->getMethod() === 'POST') {
    $task = $app->input->post->getCmd('ct_task', '');
    if ($task === 'send_magic_link') {
        if (!Session::checkToken()) {
            $error = 'Invalid token.';
        } else {
            try {
                $sent = ModCtcInvoiceninjaInvoicesHelper::sendMagicLink($params, $user);
                $message = $sent ? 'We’ve emailed you a secure portal link.' : 'Unable to send portal link.';
            } catch (\Throwable $e) {
                $error = 'Unable to send portal link.';
            }
        }
    }
}

// Load invoices
try {
    $items = ModCtcInvoiceninjaInvoicesHelper::getInvoices($params, $user);
} catch (\Throwable $e) {
    $error = 'Unable to load invoices right now.';
}

require __DIR__ . '/tmpl/default.php';
