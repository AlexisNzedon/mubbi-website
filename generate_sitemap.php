<?php
/**
 * Sitemap Generator Script
 * Run this script to generate/update sitemap.xml
 * Can be run via command line or scheduled as a cron job
 */

require_once 'asset/php/config.php';
require_once 'asset/php/Sitemap.php';

$sitemap = new Sitemap();

if ($sitemap->saveToFile('sitemap.xml')) {
    echo "Sitemap generated successfully!\n";
    echo "Location: " . __DIR__ . "/sitemap.xml\n";
} else {
    echo "Error: Failed to generate sitemap.\n";
}

?>

