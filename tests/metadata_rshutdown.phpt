--TEST--
ast\get_metadata() re-entry during RSHUTDOWN destructor does not use-after-free
--FILE--
<?php

class MetadataDtor {
    public function __destruct() {
        $meta1 = ast\get_metadata();
        $meta2 = ast\get_metadata();
        echo $meta1[ast\AST_STMT_LIST]->name, "\n";
        var_dump($meta1[ast\AST_STMT_LIST] !== $meta2[ast\AST_STMT_LIST]);
    }
}

// Populate AST_G(metadata) during normal request execution and verify caching works.
$init1 = ast\get_metadata();
$init2 = ast\get_metadata();
var_dump($init1[ast\AST_STMT_LIST] === $init2[ast\AST_STMT_LIST]);
unset($init1, $init2);

ob_start(function ($buf) {
    $meta = ast\get_metadata();
    $meta[ast\AST_STMT_LIST]->kind = new MetadataDtor();
    unset($meta);
    return $buf;
});

echo "done\n";

?>
--EXPECT--
bool(true)
done
AST_STMT_LIST
bool(true)
