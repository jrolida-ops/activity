<?php
echo "PHP Version: " . phpversion() . "\n";
echo "MySQL Extension: " . (extension_loaded('mysqli') ? 'Loaded' : 'Not Loaded') . "\n";
echo "MySQL Socket: " . ini_get('mysqli.default_socket') . "\n";
echo "MySQL Port: " . ini_get('mysqli.default_port') . "\n";
echo "MySQL Host: " . ini_get('mysqli.default_host') . "\n";
?>