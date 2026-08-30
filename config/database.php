<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'crm_sales');
define('DB_USER', 'root'); // Change for production
define('DB_PASS', ''); // Change for production

// App configuration
define('APP_NAME', 'CRM Sales - CV Solusi Surabaya');
define('APP_URL', 'http://localhost/crm-sales');

// Commission rates
define('COMMISSION_SERIOUS', 25000); // Rp25.000 for serious lead
define('COMMISSION_LOW', 0.10); // 10% for project < 5 juta
define('COMMISSION_MID', 0.12); // 12% for project 5-10 juta
define('COMMISSION_HIGH', 0.15); // 15% for project > 10 juta
define('THRESHOLD_MID', 5000000); // 5 juta
define('THRESHOLD_HIGH', 10000000); // 10 juta
