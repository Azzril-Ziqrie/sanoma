<?php
// Old address, kept so existing links still work.
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: post.php' . ($query !== '' ? "?$query" : ''), true, 301);
