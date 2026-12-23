<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

Kanso\Core\App::boot(__DIR__)->run(Kanso\Http\Request::capture());
