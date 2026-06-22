<?php
function optimizedImage($src, $alt, $class = '') {
    $webpSrc = preg_replace('/\.(jpg|jpeg|png)$/', '.webp', $src);
    
    return "
    <picture>
        <source srcset='{$webpSrc}' type='image/webp'>
        <source srcset='{$src}' type='image/jpeg'>
        <img 
            src='{$src}' 
            alt='{$alt}'
            class='{$class}'
            loading='lazy'
            width='800'
            height='600'
        >
    </picture>";
}
?> 