<?php
session_start();
header('Content-Type: application/json');

// Lấy danh sách banner từ session hoặc rebuild
$bannerBases = ['banner', 'banner1', 'banner2'];
$banners = [];

foreach ($bannerBases as $base) {
    $exts = ['jpg', 'png', 'webp'];
    foreach ($exts as $ext) {
        $filePath = __DIR__ . '/../assets/img/' . $base . '.' . $ext;
        if (file_exists($filePath)) {
            $banners[] = '/assets/img/' . $base . '.' . $ext;
            break;
        }
    }
}

// Fallback
if (empty($banners)) {
    $banners[] = '/assets/img/banner.jpg';
}

// Initialize session slide index
if (!isset($_SESSION['current_slide'])) {
    $_SESSION['current_slide'] = 0;
}

// Handle direction
$direction = $_POST['direction'] ?? 'next';

if ($direction === 'next') {
    $_SESSION['current_slide']++;
    if ($_SESSION['current_slide'] >= count($banners)) {
        $_SESSION['current_slide'] = 0;
    }
} elseif ($direction === 'prev') {
    $_SESSION['current_slide']--;
    if ($_SESSION['current_slide'] < 0) {
        $_SESSION['current_slide'] = count($banners) - 1;
    }
}

$current_banner = $banners[$_SESSION['current_slide']] ?? $banners[0];

echo json_encode([
    'success' => true,
    'banner_url' => $current_banner,
    'slide_index' => $_SESSION['current_slide']
]);
