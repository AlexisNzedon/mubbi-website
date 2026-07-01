<?php
/**
 * PHP Extensions Checker for Watermark Functionality
 * Upload this file to your server and access it via browser to check required extensions
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>PHP Extensions Check - Watermark Requirements</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #041E42; padding-bottom: 10px; }
        .status { padding: 10px; margin: 10px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        ul { line-height: 1.8; }
    </style>
</head>
<body>
    <div class="container">
        <h1>PHP Extensions Check - Watermark Requirements</h1>
        
        <h2>Required Extensions:</h2>
        
        <?php
        // Check GD Library
        $gd_loaded = extension_loaded('gd');
        $gd_functions = function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng');
        
        echo '<div class="status ' . ($gd_loaded ? 'success' : 'error') . '">';
        echo '<strong>GD Library:</strong> ' . ($gd_loaded ? '✓ Loaded' : '✗ NOT Loaded');
        echo '</div>';
        
        if ($gd_loaded) {
            $gd_info = gd_info();
            echo '<div class="info">';
            echo '<strong>GD Version:</strong> ' . (isset($gd_info['GD Version']) ? $gd_info['GD Version'] : 'Unknown') . '<br>';
            echo '<strong>JPEG Support:</strong> ' . (isset($gd_info['JPEG Support']) && $gd_info['JPEG Support'] ? 'Yes' : 'No') . '<br>';
            echo '<strong>PNG Support:</strong> ' . (isset($gd_info['PNG Support']) && $gd_info['PNG Support'] ? 'Yes' : 'No') . '<br>';
            echo '<strong>FreeType Support:</strong> ' . (isset($gd_info['FreeType Support']) && $gd_info['FreeType Support'] ? 'Yes' : 'No') . '<br>';
            echo '<strong>FreeType Linkage:</strong> ' . (isset($gd_info['FreeType Linkage']) ? $gd_info['FreeType Linkage'] : 'Unknown');
            echo '</div>';
        }
        
        // Check FreeType (for TrueType fonts)
        $freetype_available = function_exists('imagettftext');
        
        echo '<div class="status ' . ($freetype_available ? 'success' : 'warning') . '">';
        echo '<strong>FreeType (TrueType Fonts):</strong> ' . ($freetype_available ? '✓ Available' : '⚠ Not Available (will use fallback fonts)');
        echo '</div>';
        
        // Check required functions
        echo '<div class="status ' . ($gd_functions ? 'success' : 'error') . '">';
        echo '<strong>Required GD Functions:</strong> ';
        if ($gd_functions) {
            echo '✓ imagecreatefromjpeg() and imagecreatefrompng() available';
        } else {
            echo '✗ Missing required functions';
        }
        echo '</div>';
        
        // Overall status
        $all_ok = $gd_loaded && $gd_functions;
        echo '<h2>Overall Status:</h2>';
        echo '<div class="status ' . ($all_ok ? 'success' : 'error') . '">';
        if ($all_ok) {
            echo '<strong>✓ Watermark functionality should work!</strong><br>';
            if (!$freetype_available) {
                echo 'Note: TrueType fonts not available, will use built-in fonts (smaller watermark).';
            }
        } else {
            echo '<strong>✗ Watermark functionality will NOT work!</strong><br>';
            echo 'Please enable the GD extension in your PHP configuration.';
        }
        echo '</div>';
        
        // Common 403 causes
        echo '<h2>Common 403 Error Causes:</h2>';
        echo '<div class="info">';
        echo '<ul>';
        echo '<li><strong>File Permissions:</strong> Check that <code>../img/product/</code> directory is writable (chmod 755 or 775)</li>';
        echo '<li><strong>Directory Permissions:</strong> Parent directories must be executable (chmod 755)</li>';
        echo '<li><strong>.htaccess Rules:</strong> Check if .htaccess is blocking access to PHP files</li>';
        echo '<li><strong>cPanel File Manager:</strong> Ensure proper ownership (usually your cPanel username)</li>';
        echo '<li><strong>PHP Handler:</strong> Make sure PHP is enabled for the directory</li>';
        echo '</ul>';
        echo '</div>';
        
        // PHP Info link
        echo '<h2>Additional Information:</h2>';
        echo '<div class="info">';
        echo '<p>For detailed PHP configuration, check: <a href="phpinfo.php" target="_blank">phpinfo.php</a></p>';
        echo '<p><strong>To enable extensions in cPanel:</strong></p>';
        echo '<ol>';
        echo '<li>Go to cPanel → Select PHP Version</li>';
        echo '<li>Click on "Extensions"</li>';
        echo '<li>Enable: <code>gd</code> and <code>freetype</code></li>';
        echo '<li>Save changes</li>';
        echo '</ol>';
        echo '</div>';
        ?>
    </div>
</body>
</html>

