<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (['REQUEST_METHOD'] === 'POST') {
    die('POST RECEIVED BY PHP: ' . print_r(, true));
}
?>
<form method='post'>
<input type='text' name='test'>
<input type='submit'>
</form>
