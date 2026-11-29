--TEST--
ast\parse_file() throws RuntimeException when stream open fails silently
--SKIPIF--
<?php
if (!class_exists('StreamErrorMode')) {
    die('skip StreamErrorMode (PHP >= 8.6) required');
}
try {
    stream_context_get_default(['stream' => ['error_mode' => StreamErrorMode::Silent]]);
} catch (ValueError $e) {
    die('skip default context rejects StreamErrorMode::Silent');
}
?>
--FILE--
<?php

class SilentFailStreamWrapper {
    public $context;
    public function stream_open($path, $mode, $options, &$opened_path) {
        return false;
    }
}

stream_wrapper_register('astsilentfail', SilentFailStreamWrapper::class);
stream_context_get_default(['stream' => ['error_mode' => StreamErrorMode::Silent]]);

try {
    ast\parse_file('astsilentfail://test', 120);
    echo "unexpected success\n";
} catch (RuntimeException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

stream_wrapper_unregister('astsilentfail');

?>
--EXPECT--
RuntimeException: Failed to open file 'astsilentfail://test'
