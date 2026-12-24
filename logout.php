<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Logging out...</title></head>
<body>
<script>
if ('caches' in window) {
    caches.keys().then(keys => Promise.all(keys.map(k => caches.delete(k)))).finally(() => {
        window.location.href = '<?= base_url('login.php') ?>';
    });
} else {
    window.location.href = '<?= base_url('login.php') ?>';
}
</script>
</body>
</html>
