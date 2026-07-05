<?php
/**
 * Local AI config — do not commit. Gemini only.
 * Put your paid Google AI Studio API key here (starts with AIzaSy… or your project key).
 * This file loads before android-user-v2/lib/config.php, so values here override config.php.
 */

if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', 'AI_API_KEY_PLACEHOLDER'); // Replace with your actual Gemini API key
}
if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', 'gemini-1.5-flash');
}
if (!defined('GEMINI_BASE_URL')) {
    define('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta');
}
