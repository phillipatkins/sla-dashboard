<?php
define('DB_PATH', '/home/phil/Desktop/sla_dashboard/web/data/sla.sqlite');
function get_db() { static $db; if (!$db) $db = new PDO('sqlite:' . DB_PATH); return $db; }
