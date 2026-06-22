<?php
/**
 * Configuration pour la gestion des chaînes de caractères
 */

// Configuration de base
define('DEFAULT_CHARSET', 'UTF-8');
define('MAX_STRING_LENGTH', 255);
define('MIN_STRING_LENGTH', 3);

// Fonctions de gestion des chaînes
function truncateString($string, $length = 100, $suffix = '...') {
    if (mb_strlen($string) <= $length) {
        return $string;
    }
    return mb_substr($string, 0, $length) . $suffix;
}

function slugify($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = str_replace(['é', 'è', 'ê', 'ë'], 'e', $string);
    $string = str_replace(['à', 'â', 'ä'], 'a', $string);
    $string = str_replace(['î', 'ï'], 'i', $string);
    $string = str_replace(['ô', 'ö'], 'o', $string);
    $string = str_replace(['û', 'ü'], 'u', $string);
    $string = str_replace('ÿ', 'y', $string);
    $string = str_replace('ç', 'c', $string);
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $string = '';
    for ($i = 0; $i < $length; $i++) {
        $string .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $string;
}

function formatPhoneNumber($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) === 10) {
        return preg_replace('/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', '$1 $2 $3 $4 $5', $phone);
    }
    return $phone;
}

function formatPrice($price, $decimals = 2) {
    return number_format($price, $decimals, ',', ' ');
}

if (!function_exists('formatFileSize')) {
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
    }
}

function highlightText($text, $search) {
    if (empty($search)) {
        return $text;
    }
    $search = preg_quote($search, '/');
    return preg_replace('/(' . $search . ')/i', '<mark>$1</mark>', $text);
}

function removeAccents($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = str_replace(['é', 'è', 'ê', 'ë'], 'e', $string);
    $string = str_replace(['à', 'â', 'ä'], 'a', $string);
    $string = str_replace(['î', 'ï'], 'i', $string);
    $string = str_replace(['ô', 'ö'], 'o', $string);
    $string = str_replace(['û', 'ü'], 'u', $string);
    $string = str_replace('ÿ', 'y', $string);
    $string = str_replace('ç', 'c', $string);
    return $string;
}

function isPalindrome($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = removeAccents($string);
    $string = preg_replace('/[^a-z0-9]/', '', $string);
    return $string === strrev($string);
}

function countWords($string) {
    $string = trim($string);
    return count(preg_split('/\s+/', $string));
}

function countCharacters($string) {
    return mb_strlen($string, 'UTF-8');
}

function formatNumber($number, $decimals = 0) {
    return number_format($number, $decimals, ',', ' ');
}

function formatPercentage($number, $decimals = 1) {
    return number_format($number, $decimals, ',', ' ') . '%';
}

function formatDuration($seconds) {
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    $parts = [];
    if ($hours > 0) {
        $parts[] = $hours . 'h';
    }
    if ($minutes > 0) {
        $parts[] = $minutes . 'm';
    }
    if ($seconds > 0) {
        $parts[] = $seconds . 's';
    }
    
    return implode(' ', $parts);
}

function formatDateRange($start, $end) {
    $start = new DateTime($start);
    $end = new DateTime($end);
    
    if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
        return $start->format('d/m/Y');
    }
    
    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('d') . ' - ' . $end->format('d/m/Y');
    }
    
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('d/m') . ' - ' . $end->format('d/m/Y');
    }
    
    return $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y');
}

function formatAddress($address, $city, $postalCode, $country = 'France') {
    return $address . "\n" . $postalCode . ' ' . $city . "\n" . $country;
}

function formatName($firstName, $lastName) {
    return ucfirst($firstName) . ' ' . strtoupper($lastName);
}

function formatInitials($firstName, $lastName) {
    return strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
}

function formatSocialMediaHandle($platform, $username) {
    $handles = [
        'twitter' => '@',
        'instagram' => '@',
        'facebook' => '',
        'linkedin' => '',
        'github' => '@'
    ];
    
    $prefix = isset($handles[$platform]) ? $handles[$platform] : '';
    return $prefix . $username;
}

function formatHashtag($tag) {
    $tag = preg_replace('/[^a-zA-Z0-9]/', '', $tag);
    return '#' . $tag;
}

function formatMention($username) {
    return '@' . preg_replace('/[^a-zA-Z0-9_]/', '', $username);
}

function formatCode($code, $language = 'php') {
    return '<pre><code class="language-' . $language . '">' . htmlspecialchars($code) . '</code></pre>';
}

function formatQuote($text, $author = null) {
    $quote = '<blockquote>' . htmlspecialchars($text) . '</blockquote>';
    if ($author) {
        $quote .= '<cite>' . htmlspecialchars($author) . '</cite>';
    }
    return $quote;
}

function formatList($items, $type = 'ul') {
    $list = '<' . $type . '>';
    foreach ($items as $item) {
        $list .= '<li>' . htmlspecialchars($item) . '</li>';
    }
    $list .= '</' . $type . '>';
    return $list;
}

function formatTable($headers, $rows) {
    $table = '<table><thead><tr>';
    foreach ($headers as $header) {
        $table .= '<th>' . htmlspecialchars($header) . '</th>';
    }
    $table .= '</tr></thead><tbody>';
    
    foreach ($rows as $row) {
        $table .= '<tr>';
        foreach ($row as $cell) {
            $table .= '<td>' . htmlspecialchars($cell) . '</td>';
        }
        $table .= '</tr>';
    }
    
    $table .= '</tbody></table>';
    return $table;
}

function formatLink($url, $text, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<a href="' . htmlspecialchars($url) . '"' . $attrs . '>' . htmlspecialchars($text) . '</a>';
}

function formatImage($src, $alt, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<img src="' . htmlspecialchars($src) . '" alt="' . htmlspecialchars($alt) . '"' . $attrs . '>';
}

function formatButton($text, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<button' . $attrs . '>' . htmlspecialchars($text) . '</button>';
}

function formatInput($type, $name, $value = '', $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<input type="' . htmlspecialchars($type) . '" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '"' . $attrs . '>';
}

function formatLabel($for, $text) {
    return '<label for="' . htmlspecialchars($for) . '">' . htmlspecialchars($text) . '</label>';
}

function formatSelect($name, $options, $selected = '', $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    
    $select = '<select name="' . htmlspecialchars($name) . '"' . $attrs . '>';
    foreach ($options as $value => $text) {
        $isSelected = ($value == $selected) ? ' selected' : '';
        $select .= '<option value="' . htmlspecialchars($value) . '"' . $isSelected . '>' . htmlspecialchars($text) . '</option>';
    }
    $select .= '</select>';
    return $select;
}

function formatTextarea($name, $value = '', $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<textarea name="' . htmlspecialchars($name) . '"' . $attrs . '>' . htmlspecialchars($value) . '</textarea>';
}

function formatForm($action, $method = 'post', $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<form action="' . htmlspecialchars($action) . '" method="' . htmlspecialchars($method) . '"' . $attrs . '>';
}

function formatDiv($content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<div' . $attrs . '>' . $content . '</div>';
}

function formatSpan($content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<span' . $attrs . '>' . $content . '</span>';
}

function formatParagraph($content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<p' . $attrs . '>' . $content . '</p>';
}

function formatHeading($level, $content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<h' . $level . $attrs . '>' . $content . '</h' . $level . '>';
}

function formatStrong($content) {
    return '<strong>' . $content . '</strong>';
}

function formatEm($content) {
    return '<em>' . $content . '</em>';
}

function formatMark($content) {
    return '<mark>' . $content . '</mark>';
}

function formatSmall($content) {
    return '<small>' . $content . '</small>';
}

function formatDel($content) {
    return '<del>' . $content . '</del>';
}

function formatIns($content) {
    return '<ins>' . $content . '</ins>';
}

function formatSub($content) {
    return '<sub>' . $content . '</sub>';
}

function formatSup($content) {
    return '<sup>' . $content . '</sup>';
}

function formatCodeInline($content) {
    return '<code>' . htmlspecialchars($content) . '</code>';
}

function formatPre($content) {
    return '<pre>' . htmlspecialchars($content) . '</pre>';
}

function formatBr() {
    return '<br>';
}

function formatHr() {
    return '<hr>';
}

function formatNav($items) {
    $nav = '<nav><ul>';
    foreach ($items as $item) {
        $nav .= '<li>' . formatLink($item['url'], $item['text']) . '</li>';
    }
    $nav .= '</ul></nav>';
    return $nav;
}

function formatFooter($content) {
    return '<footer>' . $content . '</footer>';
}

function formatHeader($content) {
    return '<header>' . $content . '</header>';
}

function formatMain($content) {
    return '<main>' . $content . '</main>';
}

function formatArticle($content) {
    return '<article>' . $content . '</article>';
}

function formatSection($content) {
    return '<section>' . $content . '</section>';
}

function formatAside($content) {
    return '<aside>' . $content . '</aside>';
}

function formatFigure($image, $caption) {
    return '<figure>' . formatImage($image['src'], $image['alt']) . '<figcaption>' . $caption . '</figcaption></figure>';
}

function formatDetails($summary, $content) {
    return '<details><summary>' . $summary . '</summary>' . $content . '</details>';
}

function formatDialog($content, $open = false) {
    $openAttr = $open ? ' open' : '';
    return '<dialog' . $openAttr . '>' . $content . '</dialog>';
}

function formatProgress($value, $max = 100) {
    return '<progress value="' . $value . '" max="' . $max . '"></progress>';
}

function formatMeter($value, $min = 0, $max = 100, $low = 25, $high = 75) {
    return '<meter value="' . $value . '" min="' . $min . '" max="' . $max . '" low="' . $low . '" high="' . $high . '"></meter>';
}

function formatTime($datetime, $format = 'Y-m-d H:i:s') {
    return '<time datetime="' . $datetime . '">' . date($format, strtotime($datetime)) . '</time>';
}

function formatData($value, $label) {
    return '<data value="' . $value . '">' . $label . '</data>';
}

function formatOutput($name, $for) {
    return '<output name="' . $name . '" for="' . $for . '"></output>';
}

function formatPicture($sources, $img) {
    $picture = '<picture>';
    foreach ($sources as $source) {
        $picture .= '<source srcset="' . $source['srcset'] . '" media="' . $source['media'] . '">';
    }
    $picture .= formatImage($img['src'], $img['alt']);
    $picture .= '</picture>';
    return $picture;
}

function formatVideo($sources, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    
    $video = '<video' . $attrs . '>';
    foreach ($sources as $source) {
        $video .= '<source src="' . $source['src'] . '" type="' . $source['type'] . '">';
    }
    $video .= '</video>';
    return $video;
}

function formatAudio($sources, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    
    $audio = '<audio' . $attrs . '>';
    foreach ($sources as $source) {
        $audio .= '<source src="' . $source['src'] . '" type="' . $source['type'] . '">';
    }
    $audio .= '</audio>';
    return $audio;
}

function formatCanvas($width, $height, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<canvas width="' . $width . '" height="' . $height . '"' . $attrs . '></canvas>';
}

function formatSvg($content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<svg' . $attrs . '>' . $content . '</svg>';
}

function formatMath($content) {
    return '<math>' . $content . '</math>';
}

function formatScript($src, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<script src="' . htmlspecialchars($src) . '"' . $attrs . '></script>';
}

function formatStyle($content) {
    return '<style>' . $content . '</style>';
}

function formatMeta($name, $content) {
    return '<meta name="' . htmlspecialchars($name) . '" content="' . htmlspecialchars($content) . '">';
}

function formatLinkStylesheet($href) {
    return '<link rel="stylesheet" href="' . htmlspecialchars($href) . '">';
}

function formatBase($href, $target = '_blank') {
    return '<base href="' . htmlspecialchars($href) . '" target="' . htmlspecialchars($target) . '">';
}

function formatTitle($content) {
    return '<title>' . htmlspecialchars($content) . '</title>';
}

function formatHead($content) {
    return '<head>' . $content . '</head>';
}

function formatBody($content, $attributes = []) {
    $attrs = '';
    foreach ($attributes as $key => $value) {
        $attrs .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
    }
    return '<body' . $attrs . '>' . $content . '</body>';
}

function formatHtml($content, $lang = 'fr') {
    return '<!DOCTYPE html><html lang="' . $lang . '">' . $content . '</html>';
} 