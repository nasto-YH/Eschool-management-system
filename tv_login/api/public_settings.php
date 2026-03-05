<?php
/**
 * Public Settings API
 * Returns public branding info: school name, logo URL, primary & secondary colors
 * No authentication required
 */

require_once '../../config/database.php';

// Headers
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

function build_absolute_url(string $pathOrUrl): string {
    if ($pathOrUrl === '') return '';
    // Already absolute
    if (preg_match('/^https?:\/\//i', $pathOrUrl)) {
        return $pathOrUrl;
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if ($pathOrUrl[0] !== '/') {
        $pathOrUrl = '/' . $pathOrUrl;
    }
    return $scheme . '://' . $host . $pathOrUrl;
}

try {
    // Fetch platform settings
    $stmt = $pdo->prepare("SELECT school_name, logo_url, primary_color, secondary_color FROM platform_settings WHERE id = 1");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Defaults
    $schoolName = $settings['school_name'] ?? 'Scratch E-School';
    $primary = $settings['primary_color'] ?? '#667eea';
    $secondary = $settings['secondary_color'] ?? '#764ba2';
    $logoUrl = $settings['logo_url'] ?? '';

    // If logo not set, try to discover latest logo in assets/images
    if ($logoUrl === '') {
        $assetsDir = realpath(__DIR__ . '/../../assets/images');
        $latestLogo = '';
        if ($assetsDir && is_dir($assetsDir)) {
            $files = scandir($assetsDir);
            $candidates = [];
            foreach ($files as $f) {
                if ($f === '.' || $f === '..') continue;
                if (preg_match('/^logo_\d+\.(png|jpg|jpeg|gif|webp)$/i', $f)) {
                    $candidates[] = $f;
                }
            }
            if (!empty($candidates)) {
                usort($candidates, function($a, $b) use ($assetsDir) {
                    return filemtime($assetsDir . DIRECTORY_SEPARATOR . $b) <=> filemtime($assetsDir . DIRECTORY_SEPARATOR . $a);
                });
                $latestLogo = '/assets/images/' . $candidates[0];
            }
        }
        $logoUrl = $latestLogo !== '' ? $latestLogo : '/assets/images/logo.png';
    }

    // Prefer using serve_logo.php if present and logo file looks like our pattern
    if (strpos($logoUrl, 'serve_logo.php') === false && preg_match('/\/assets\/images\/(logo_\d+\.[a-zA-Z0-9]+)$/', $logoUrl, $m)) {
        // Build a friendly URL via serve_logo.php
        $logoUrl = '/Scratch_Eschoo/serve_logo.php?file=' . urlencode($m[1]);
    }

    $absoluteLogo = build_absolute_url($logoUrl);

    echo json_encode([
        'success' => true,
        'data' => [
            'name' => $schoolName,
            'logo' => $absoluteLogo,
            'primary_color' => $primary,
            'secondary_color' => $secondary
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load public settings: ' . $e->getMessage()
    ]);
}
?>


