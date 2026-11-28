--TEST--
ast\parse_file() propagates stream wrapper exceptions and restores error handling
--FILE--
<?php

class ThrowingReadStreamWrapper {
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
        throw new InvalidArgumentException('read failed');
    }
    public function stream_close() {}
}

class ThrowingCloseStreamWrapper {
    public $context;
    private $done = false;
    public function stream_open($path, $mode, $options, &$opened_path) {
        return true;
    }
    public function stream_stat() {
        return false;
    }
    public function stream_eof() {
        return $this->done;
    }
    public function stream_read($count) {
        if ($this->done) {
            return '';
        }
        $this->done = true;
        return '<?php $x = 08;';
    }
    public function stream_close() {
        throw new InvalidArgumentException('close failed');
    }
}

stream_wrapper_register('astthrowread', ThrowingReadStreamWrapper::class);
stream_wrapper_register('astthrowclose', ThrowingCloseStreamWrapper::class);

foreach (['astthrowread://test', 'astthrowclose://test'] as $uri) {
    try {
        ast\parse_file($uri, 120);
        echo "unexpected success: $uri\n";
    } catch (Throwable $e) {
        echo get_class($e), ": ", $e->getMessage(), " (prev=", $e->getPrevious() === null ? 'null' : get_class($e->getPrevious()), ")\n";
    }
}

$warningCaught = false;
set_error_handler(function ($errno, $errstr) use (&$warningCaught) {
    $warningCaught = ($errno === E_USER_WARNING && $errstr === 'normal error handling');
    return true;
});
trigger_error('normal error handling', E_USER_WARNING);
restore_error_handler();
var_dump($warningCaught);

stream_wrapper_unregister('astthrowread');
stream_wrapper_unregister('astthrowclose');

?>
--EXPECT--
InvalidArgumentException: read failed (prev=null)
InvalidArgumentException: close failed (prev=null)
bool(true)
