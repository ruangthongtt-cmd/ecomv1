<?php
declare(strict_types=1);

/**
 * Homepage fragment: ERP top sellers (loaded async so index.php TTFB stays fast).
 */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/lang.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: private, max-age=60');

include dirname(__DIR__) . '/includes/_home_top_sellers_section.php';
