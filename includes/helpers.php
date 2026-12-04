<?php
// includes/helpers.php
// Small helper functions shared by several pages.
// The session must be started before csrf_token() / csrf_is_valid() are used.

if (!function_exists('csrf_token')) {
    // Returns the CSRF token of this session (creates it the first time)
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_is_valid')) {
    // True only if the submitted token matches the one stored in the session
    function csrf_is_valid($submitted): bool
    {
        return is_string($submitted)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $submitted);
    }
}

if (!function_exists('post_text')) {
    // Reads a text field from $_POST. Anything that is not plain text becomes ''.
    function post_text(string $key): string
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            return '';
        }
        // Browsers on Windows send line breaks as \r\n, we store them as \n
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        return trim($value);
    }
}


if (!function_exists('can_manage_recipe')) {
    // True if the logged-in user owns the recipe OR is an admin.
    // $recipe must contain the 'user_id' column of the recipes table.
    // If anything is missing, the answer is false (safe by default).
    function can_manage_recipe(array $recipe): bool
    {
        if (!isset($_SESSION['user_id'], $recipe['user_id'])) {
            return false;
        }
        if (($_SESSION['role'] ?? '') === 'admin') {
            return true;
        }
        return (int) $recipe['user_id'] === (int) $_SESSION['user_id'];
    }
}
