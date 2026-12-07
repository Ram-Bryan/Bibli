<?php

define('DB_PATH', getenv('DB_PATH') ?: __DIR__ . '/../data/biblio.db');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
