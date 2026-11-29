--TEST--
ast\parse_file() restores error handling on bailout during stream read
--INI--
fatal_error_backtraces=0
--FILE--
<?php

error_reporting(E_ALL & ~E_DEPRECATED);

register_shutdown_function(function () {
    $warningCaught = false;
    set_error_handler(function ($errno, $errstr) use (&$warningCaught) {
        $warningCaught = ($errno === E_USER_WARNING && $errstr === 'shutdown warning');
        return true;
    });
    trigger_error('shutdown warning', E_USER_WARNING);
    restore_error_handler();
    echo $warningCaught ? "error_handling restored\n" : "error_handling leaked\n";
});

class BailoutStreamWrapper {
    public $context;
    public function stream_open($path, $mode, $options, &$opened_path) {
        return true;
    }
    public function stream_stat() {
        return false;
    }
    public function stream_eof() {
        return false;
    }
    public function stream_read($count) {
        trigger_error('fatal in read', E_USER_ERROR);
    }
    public function stream_close() {}
}

stream_wrapper_register('astbail', BailoutStreamWrapper::class);
ast\parse_file('astbail://test', 120);

?>
--EXPECTF--
Fatal error: fatal in read in %s on line %d
error_handling restored
