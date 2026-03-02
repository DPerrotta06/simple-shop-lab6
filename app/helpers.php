<?php
// app/helpers.php

// Store a flash message in the session.
// $type should be 'success' or 'error' — matches the CSS classes in style.css.
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

// Render all flash messages as HTML and clear them from the session.
// Call this once in the header — messages appear on the next page load.
function display_flash(): string {
    if (empty($_SESSION['flash'])) return '';

    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $type    = htmlspecialchars($f['type']);
        $message = htmlspecialchars($f['message']);
        $html .= "<div class=\"alert {$type}\">{$message}</div>\n";
    }
    unset($_SESSION['flash']);
    return $html;
}
