<?php
header('Content-Type: application/json; charset=utf-8');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$q = mb_substr($q, 0, 100);

$suggestions = [];

// Try database first
include '../config.php';
if (isset($conn) && $conn && $q !== '') {
    $safe = mysqli_real_escape_string($conn, $q);
    $sql = "SELECT name FROM products WHERE name LIKE '%$safe%' LIMIT 8";
    $res = @mysqli_query($conn, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            if (isset($r['name']) && $r['name'] !== '') $suggestions[] = $r['name'];
        }
    }
}

// Fallback sample suggestions when DB empty or not available
if (empty($suggestions)) {
    $samples = [
        'Converse 05 Cao Đen REP',
        'Converse 05 Thấp Đen REP',
        'Giày Asics Court',
        'Giày MLB LA Kem',
        'Giày MLB NY Yankees',
        'New Balance 300',
        'Giày Thể Thao Nam',
        'Giày Thể Thao Nữ'
    ];

    if ($q === '') {
        $suggestions = array_slice($samples, 0, 8);
    } else {
        foreach ($samples as $s) {
            if (stripos($s, $q) !== false) $suggestions[] = $s;
            if (count($suggestions) >= 8) break;
        }
    }
}

// unique and reindex
$out = array_values(array_unique($suggestions));
echo json_encode($out, JSON_UNESCAPED_UNICODE);
