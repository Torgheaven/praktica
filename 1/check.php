<?php
require 'config.php';
$halls = db()->query('SELECT * FROM halls')->fetchAll();
echo '<pre>'; print_r($halls); echo '</pre>';