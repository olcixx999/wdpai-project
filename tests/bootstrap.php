<?php

declare(strict_types=1);

// The app runs in Polish time (public/index.php); tests use the same zone so dates match.
date_default_timezone_set('Europe/Warsaw');

require dirname(__DIR__) . '/vendor/autoload.php';
