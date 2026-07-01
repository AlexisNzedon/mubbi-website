<?php
/**
 * Quick SEO Features Test Script
 * Run this script to verify SEO implementation is working
 * Usage: php test_seo.php or visit http://localhost/mubbi/test_seo.php
 */

require_once 'asset/php/config.php';
require_once 'asset/php/SEO.php';
require_once 'asset/php/Sitemap.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>SEO Features Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .test-section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
        .pass { color: #28a745; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .checklist { list-style: none; padding: 0; }
        .checklist li { padding: 8px 0; border-bottom: 1px solid #eee; }
        .checklist li:before { content: '✓ '; color: #28a745; font-weight: bold; margin-right: 10px; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔍 SEO Features Test Report</h1>
    <p><strong>Generated:</strong> " . date('Y-m-d H:i:s') . "</p>";

$tests_passed = 0;
$tests_failed = 0;
$results = [];

// Test 1: SEO Class Exists
echo "<div class='test-section'>";
echo "<h2>Test 1: SEO Class</h2>";
try {
    $seo = new SEO();
    echo "<p class='pass'>✓ SEO class loaded successfully</p>";
    $tests_passed++;
    $results[] = ['test' => 'SEO Class', 'status' => 'pass'];
} catch (Exception $e) {
    echo "<p class='fail'>✗ SEO class failed to load: " . $e->getMessage() . "</p>";
    $tests_failed++;
    $results[] = ['test' => 'SEO Class', 'status' => 'fail', 'error' => $e->getMessage()];
}
echo "</div>";

// Test 2: Meta Tags Generation
echo "<div class='test-section'>";
echo "<h2>Test 2: Meta Tags Generation</h2>";
try {
    $seo = new SEO();
    $test_data = [
        'title' => 'Test Page Title',
        'description' => 'Test description for SEO',
        'keywords' => 'test, seo, keywords',
        'url' => 'http://localhost/mubbi/test',
        'image' => 'http://localhost/mubbi/asset/img/Mubbi.jpg'
    ];
    $meta_tags = $seo->generateMetaTags($test_data);
    
    if (strpos($meta_tags, '<title>') !== false && 
        strpos($meta_tags, 'og:title') !== false && 
        strpos($meta_tags, 'twitter:card') !== false) {
        echo "<p class='pass'>✓ Meta tags generated successfully</p>";
        echo "<p class='info'>Generated tags include: Title, Description, Open Graph, Twitter Cards</p>";
        $tests_passed++;
        $results[] = ['test' => 'Meta Tags', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ Meta tags incomplete</p>";
        $tests_failed++;
        $results[] = ['test' => 'Meta Tags', 'status' => 'fail'];
    }
} catch (Exception $e) {
    echo "<p class='fail'>✗ Meta tags generation failed: " . $e->getMessage() . "</p>";
    $tests_failed++;
    $results[] = ['test' => 'Meta Tags', 'status' => 'fail', 'error' => $e->getMessage()];
}
echo "</div>";

// Test 3: Structured Data Generation
echo "<div class='test-section'>";
echo "<h2>Test 3: Structured Data (JSON-LD)</h2>";
try {
    $seo = new SEO();
    $test_structured = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => 'Test Product',
        'description' => 'Test product description'
    ];
    $test_data = ['structured_data' => $test_structured];
    $structured = $seo->generateStructuredData($test_data);
    
    if (!empty($structured) && strpos($structured, 'application/ld+json') !== false) {
        echo "<p class='pass'>✓ Structured data generated successfully</p>";
        echo "<pre>" . htmlspecialchars(substr($structured, 0, 200)) . "...</pre>";
        $tests_passed++;
        $results[] = ['test' => 'Structured Data', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ Structured data generation failed</p>";
        $tests_failed++;
        $results[] = ['test' => 'Structured Data', 'status' => 'fail'];
    }
} catch (Exception $e) {
    echo "<p class='fail'>✗ Structured data generation error: " . $e->getMessage() . "</p>";
    $tests_failed++;
    $results[] = ['test' => 'Structured Data', 'status' => 'fail', 'error' => $e->getMessage()];
}
echo "</div>";

// Test 4: Sitemap Class
echo "<div class='test-section'>";
echo "<h2>Test 4: Sitemap Generation</h2>";
try {
    $sitemap = new Sitemap();
    $sitemap->addUrl('', 1.0, 'daily');
    $sitemap->addUrl('about.php', 0.8, 'monthly');
    $xml = $sitemap->generate();
    
    if (!empty($xml) && strpos($xml, '<?xml') !== false && strpos($xml, '<urlset') !== false) {
        echo "<p class='pass'>✓ Sitemap generation working</p>";
        echo "<p class='info'>Sitemap XML structure is valid</p>";
        $tests_passed++;
        $results[] = ['test' => 'Sitemap', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ Sitemap generation failed</p>";
        $tests_failed++;
        $results[] = ['test' => 'Sitemap', 'status' => 'fail'];
    }
} catch (Exception $e) {
    echo "<p class='fail'>✗ Sitemap class error: " . $e->getMessage() . "</p>";
    $tests_failed++;
    $results[] = ['test' => 'Sitemap', 'status' => 'fail', 'error' => $e->getMessage()];
}
echo "</div>";

// Test 5: Robots.txt
echo "<div class='test-section'>";
echo "<h2>Test 5: Robots.txt File</h2>";
$robots_path = __DIR__ . '/robots.txt';
if (file_exists($robots_path)) {
    $robots_content = file_get_contents($robots_path);
    if (strpos($robots_content, 'User-agent') !== false) {
        echo "<p class='pass'>✓ robots.txt exists and contains directives</p>";
        if (strpos($robots_content, 'Sitemap:') !== false) {
            echo "<p class='pass'>✓ Sitemap reference found in robots.txt</p>";
        } else {
            echo "<p class='info'>ℹ Sitemap reference not found (optional)</p>";
        }
        $tests_passed++;
        $results[] = ['test' => 'Robots.txt', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ robots.txt exists but appears empty or invalid</p>";
        $tests_failed++;
        $results[] = ['test' => 'Robots.txt', 'status' => 'fail'];
    }
} else {
    echo "<p class='fail'>✗ robots.txt file not found</p>";
    $tests_failed++;
    $results[] = ['test' => 'Robots.txt', 'status' => 'fail'];
}
echo "</div>";

// Test 6: Check Header File
echo "<div class='test-section'>";
echo "<h2>Test 6: Header File Integration</h2>";
$header_path = __DIR__ . '/inc/header.php';
if (file_exists($header_path)) {
    $header_content = file_get_contents($header_path);
    if (strpos($header_content, 'SEO.php') !== false && 
        strpos($header_content, 'generateMetaTags') !== false) {
        echo "<p class='pass'>✓ Header file includes SEO class and methods</p>";
        $tests_passed++;
        $results[] = ['test' => 'Header Integration', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ Header file missing SEO integration</p>";
        $tests_failed++;
        $results[] = ['test' => 'Header Integration', 'status' => 'fail'];
    }
} else {
    echo "<p class='fail'>✗ Header file not found</p>";
    $tests_failed++;
    $results[] = ['test' => 'Header Integration', 'status' => 'fail'];
}
echo "</div>";

// Test 7: Check Product Page Implementation
echo "<div class='test-section'>";
echo "<h2>Test 7: Product Page SEO Implementation</h2>";
$item_path = __DIR__ . '/item.php';
if (file_exists($item_path)) {
    $item_content = file_get_contents($item_path);
    if (strpos($item_content, 'seo_data') !== false && 
        strpos($item_content, 'SEO.php') !== false) {
        echo "<p class='pass'>✓ Product page (item.php) has SEO implementation</p>";
        $tests_passed++;
        $results[] = ['test' => 'Product Page SEO', 'status' => 'pass'];
    } else {
        echo "<p class='fail'>✗ Product page missing SEO implementation</p>";
        $tests_failed++;
        $results[] = ['test' => 'Product Page SEO', 'status' => 'fail'];
    }
} else {
    echo "<p class='info'>ℹ Product page file not found (may be using different structure)</p>";
}
echo "</div>";

// Summary
echo "<div class='test-section' style='background: #e7f3ff; border-left-color: #007bff;'>";
echo "<h2>📊 Test Summary</h2>";
echo "<p><strong>Total Tests:</strong> " . ($tests_passed + $tests_failed) . "</p>";
echo "<p class='pass'><strong>Passed:</strong> $tests_passed</p>";
echo "<p class='fail'><strong>Failed:</strong> $tests_failed</p>";

$percentage = ($tests_passed + $tests_failed) > 0 ? round(($tests_passed / ($tests_passed + $tests_failed)) * 100) : 0;
echo "<p><strong>Success Rate:</strong> $percentage%</p>";

if ($tests_failed == 0) {
    echo "<p style='color: #28a745; font-size: 18px; font-weight: bold;'>✅ All tests passed! SEO implementation is working correctly.</p>";
} else {
    echo "<p style='color: #dc3545; font-size: 18px; font-weight: bold;'>⚠️ Some tests failed. Please review the errors above.</p>";
}
echo "</div>";

// Next Steps
echo "<div class='test-section'>";
echo "<h2>📋 Next Steps for Testing</h2>";
echo "<ul class='checklist'>";
echo "<li>View page source of actual pages (homepage, product pages) to verify meta tags</li>";
echo "<li>Test with Google Rich Results Test: <a href='https://search.google.com/test/rich-results' target='_blank'>https://search.google.com/test/rich-results</a></li>";
echo "<li>Test Open Graph with Facebook Debugger: <a href='https://developers.facebook.com/tools/debug/' target='_blank'>https://developers.facebook.com/tools/debug/</a></li>";
echo "<li>Generate sitemap: Run <code>php generate_sitemap.php</code> or visit <code>generate_sitemap.php</code></li>";
echo "<li>Check sitemap.xml: Visit <code>http://localhost/mubbi/sitemap.xml</code></li>";
echo "<li>Check robots.txt: Visit <code>http://localhost/mubbi/robots.txt</code></li>";
echo "</ul>";
echo "</div>";

echo "</div></body></html>";
?>

