<?php
header('Content-Type: text/plain; charset=utf-8');
echo "pdo_mysql: " . (extension_loaded('pdo_mysql') ? 'SI' : 'NO') . "\n\n";
foreach (['localhost', '127.0.0.1'] as $h) {
    foreach (['3306', '3307'] as $p) {
        try {
            new PDO("mysql:host=$h;port=$p;dbname=uniformate;charset=utf8mb4", 'root', '');
            echo "$h:$p -> CONECTA\n";
        } catch (Throwable $e) {
            echo "$h:$p -> " . $e->getMessage() . "\n";
        }
    }
}