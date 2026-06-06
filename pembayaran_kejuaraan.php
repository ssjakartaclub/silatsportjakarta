<?php
$query = $_GET;
if (isset($query['tab'])) {
    if ($query['tab'] === 'pembayaran') {
        $query['tab'] = 'keuangan';
    }
    if ($query['tab'] === 'kejuaraan') {
        $query['tab'] = 'event';
    }
}
$qs = !empty($query) ? '?' . http_build_query($query) : '';
header('Location: kejuaraan.php' . $qs);
exit;
