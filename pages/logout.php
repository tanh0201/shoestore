<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// If user was logged in, remove their server-side cart (cart_items) so it won't be restored on next login
$userId = null;
if (!empty($_SESSION['user']['id'])) {
    $userId = intval($_SESSION['user']['id']);
}

// Include DB config if available to remove cart rows
if ($userId !== null) {
    // attempt to include config to get $conn if present
    $cfg = __DIR__ . '/..//config.php';
    if (file_exists($cfg)) {
        include_once $cfg;
        if (isset($conn) && $conn) {
            $del = $conn->prepare('DELETE FROM cart_items WHERE user_id = ?');
            if ($del) {
                $del->bind_param('i', $userId);
                $del->execute();
                $del->close();
            }
        }
    }
}

// Clear session data on server
session_unset();
session_destroy();

// Output minimal HTML/JS to clear client-side storage and redirect
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Đăng xuất</title>
    <script>
        try {
            // Clear known cart keys and entire localStorage for safety
            localStorage.removeItem('xshop_cart');
            localStorage.removeItem('cart');
            // Optionally clear all localStorage (uncomment if desired):
            // localStorage.clear();
        } catch (e) {
            console.log('localStorage clear error', e);
        }
        // Small delay to ensure storage cleared, then redirect
        setTimeout(function() {
            window.location.href = '/index.php';
        }, 120);
    </script>
</head>

<body>
    <p>Đang đăng xuất...</p>
</body>

</html>