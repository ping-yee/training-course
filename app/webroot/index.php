<?php

require_once dirname(__DIR__) . '/libs/error_responder.php';

$initialBufferLevel = ob_get_level();
ob_start();

try {
    require_once dirname(__DIR__) . '/config/bootstrap.php';
    require_once APP . '/libs/dispatcher.php';

    $dispatcher = new Dispatcher();
    $dispatcher->dispatch($_SERVER['REQUEST_URI']);
    ob_end_flush();
} catch (Throwable $exception) {
    while (ob_get_level() > $initialBufferLevel) {
        ob_end_clean();
    }
    ErrorResponder::render($exception);
}
