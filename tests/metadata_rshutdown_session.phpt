--TEST--
ast\get_metadata() called from session save handler during RSHUTDOWN
--SKIPIF--
<?php
if (!extension_loaded('session')) {
    die('skip session extension required');
}
$exts = get_loaded_extensions();
$astIdx = array_search('ast', $exts, true);
$sessionIdx = array_search('session', $exts, true);
if ($astIdx === false || $sessionIdx === false || $astIdx < $sessionIdx) {
    die('skip requires ast to be loaded after session so ast RSHUTDOWN runs first');
}
?>
--FILE--
<?php

class AstMetadataSessionHandler implements SessionHandlerInterface {
    public function open($path, $name): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string { return ''; }
    public function write($id, $data): bool {
        $meta1 = ast\get_metadata();
        $meta2 = ast\get_metadata();
        if (!isset($meta1[ast\AST_STMT_LIST]) || $meta1[ast\AST_STMT_LIST]->name !== 'AST_STMT_LIST') {
            echo "unexpected metadata\n";
        } else {
            echo "write ok: ", $meta1[ast\AST_STMT_LIST]->name, "\n";
            var_dump($meta1[ast\AST_STMT_LIST] !== $meta2[ast\AST_STMT_LIST]);
        }
        return true;
    }
    public function destroy($id): bool { return true; }
    public function gc($max_lifetime): int { return 0; }
    public function create_sid(): string { return 'astmetadatatest12345'; }
    public function validateId($id): bool { return true; }
    public function updateTimestamp($id, $data): bool { return true; }
}

$meta = ast\get_metadata();
$initName = $meta[ast\AST_STMT_LIST]->name;
unset($meta);

session_set_save_handler(new AstMetadataSessionHandler(), false);
session_id('astmetadatatest12345');
session_start();
$_SESSION['k'] = 'v';

echo "init ok: ", $initName, "\n";

?>
--EXPECT--
init ok: AST_STMT_LIST
write ok: AST_STMT_LIST
bool(true)
