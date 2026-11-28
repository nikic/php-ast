--TEST--
ast\parse_file() blocks Fiber switches across replaced error handling and restores unblocked state
--SKIPIF--
<?php if (PHP_VERSION_ID < 80100) die('skip PHP >= 8.1 only'); ?>
--FILE--
<?php

class FiberSwitchStreamWrapper {
    public $context;
    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool {
        Fiber::suspend('opened');
        return false;
    }
}

stream_wrapper_register('astfiber', FiberSwitchStreamWrapper::class);

$fiber = new Fiber(function () {
    try {
        $res = ast\parse_file('astfiber://test', 120);
        echo "unexpected return: ", gettype($res), "\n";
    } catch (Throwable $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
    $resumed = Fiber::suspend('after');
    echo "resumed: ", $resumed, "\n";
});

$val = $fiber->start();
echo "suspended: ", $val, "\n";
$fiber->resume('ok');

$warningCaught = false;
set_error_handler(function ($errno, $errstr) use (&$warningCaught) {
    $warningCaught = ($errno === E_USER_WARNING && $errstr === 'still normal');
    return true;
});
trigger_error('still normal', E_USER_WARNING);
restore_error_handler();
var_dump($warningCaught);

stream_wrapper_unregister('astfiber');

?>
--EXPECTF--
FiberError: Cannot switch fibers in current execution context
suspended: after
resumed: ok
bool(true)
