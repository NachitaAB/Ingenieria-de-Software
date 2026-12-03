<?php
header('Content-Type: text/plain; charset=utf-8');

echo 'PHP: ' . PHP_VERSION . PHP_EOL;
echo 'GD: ' . (extension_loaded('gd') ? 'Sí' : 'No') . PHP_EOL;
echo 'JPEG: ' . (function_exists('imagecreatefromjpeg') ? 'Sí' : 'No') . PHP_EOL;
echo 'PNG: ' . (function_exists('imagecreatefrompng') ? 'Sí' : 'No') . PHP_EOL;
echo 'Fileinfo: ' . (class_exists('finfo') ? 'Sí' : 'No') . PHP_EOL;