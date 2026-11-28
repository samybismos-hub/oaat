<?php
$h = file_get_contents('c:/laragon/www/oaat/actualites.html');

// Find main sections
$sections = [];
preg_match('/<main[^>]*>(.+?)<\/main>/s', $h, $m);
$main = $m[1] ?? '';

// Find all section tags and their IDs
preg_match_all('/<section[^>]*id=(["\'])([^"\']+)\\1[^>]*>/i', $h, $matches, PREG_SET_ORDER);
foreach ($m in $matches) {
    echo "Section: {$m[2]}\n";
}

// Find #feed, #ct, #nl, #em ids
preg_match_all('/<(?:section|div|form|button)[^>]*\bid=(["\'])([^"\']+)\\1[^>]*>/i', $h, $matches, PREG_SET_ORDER);
foreach ($m in $matches) {
    echo "Element #{$m[2]}\n";
}

// Find article elements
preg_match_all('/<article[^>]*>/i', $h, $matches, PREG_SET_ORDER);
foreach ($m in $matches) {
    echo "Article: {$m[0]}\n";
}