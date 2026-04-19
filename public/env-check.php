<?php


echo 'PHP version: ' . PHP_VERSION . '<br>';
echo 'Loaded php.ini: ' . php_ini_loaded_file() . '<br>';
echo 'curl: ' . (extension_loaded('curl') ? 'yes' : 'no') . '<br>';
echo 'pdo_mysql: ' . (extension_loaded('pdo_mysql') ? 'yes' : 'no') . '<br>';
echo 'mysqli: ' . (extension_loaded('mysqli') ? 'yes' : 'no') . '<br>';