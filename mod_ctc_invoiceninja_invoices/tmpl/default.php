<?php
defined('_JEXEC') or die;

/** @var array $items */
/** @var string|null $error */

if (!empty($error)) {
    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>';
}

if (empty($items)) {
    echo '<p>No invoices found.</p>';
} else {
    echo '<div class="ct-my-invoices" style="overflow-x:auto;">';
    echo '<table class="table table-striped" style="min-width:720px">';
    echo '<thead><tr>'
        . '<th>Invoice #</th>'
        . '<th>Date</th>'
        . '<th>Due</th>'
        . '<th>Status</th>'
        . '<th style="text-align:right;">Balance</th>'
        . '<th></th>'
        . '</tr></thead><tbody>';

    foreach ($items as $inv) {
        $number   = htmlspecialchars($inv['number'] ?? '-', ENT_QUOTES, 'UTF-8');
        $date     = htmlspecialchars($inv['date'] ?? '-', ENT_QUOTES, 'UTF-8');
        $dueDate  = htmlspecialchars($inv['due_date'] ?? '-', ENT_QUOTES, 'UTF-8');
        $balance  = isset($inv['balance']) ? number_format((float)$inv['balance'], 2) : '0.00';

        $publicUrl = '';
        if (!empty($inv['invitations'][0]['link'])) {
            $publicUrl = $inv['invitations'][0]['link'];
        } elseif (!empty($inv['invitations'][0]['key'])) {
            $publicUrl = rtrim($params->get('api_base'), '/') . '/view/' . $inv['invitations'][0]['key'];
        }

        $statusId = (int)($inv['status_id'] ?? 0);
        $status = match ($statusId) {
            1 => 'Draft',
            2 => 'Sent',
            3 => 'Viewed',
            4 => 'Approved',
            5 => 'Partial',
            6 => 'Paid',
            default => 'Open',
        };

        echo '<tr>';
        echo '<td>' . $number . '</td>';
        echo '<td>' . $date . '</td>';
        echo '<td>' . $dueDate . '</td>';
        echo '<td>' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td style="text-align:right;">$' . $balance . '</td>';
        echo '<td>';
        if ($publicUrl) {
            echo '<a class="btn btn-sm btn-success" href="' . htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">View / Pay</a>';
        } else {
            echo '-';
        }
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

// Optional Upgrade link (static URL)
if ($params->get('show_upgrade', '1') === '1') {
    echo '<p style="margin-top:1rem;font-size:0.9rem;">Want filters, magic links, and more? <a href="https://www.canetree.com/extensions/client-invoices-for-invoice-ninja-module" target="_blank" rel="noopener">Upgrade to Pro</a>.</p>';
}
