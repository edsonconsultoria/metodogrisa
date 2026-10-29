<?php

// Front controller na raiz de /metodogrisa: delega para public/index.php mantendo a URL base correta.
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';
require __DIR__.'/public/index.php';
