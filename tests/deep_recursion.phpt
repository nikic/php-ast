--TEST--
Deeply nested AST throws Error instead of overflowing C stack
--INI--
zend.max_allowed_stack_size=1M
--FILE--
<?php

function checkDepthError(Throwable $e, $label) {
    $allowed = [
        'Maximum call stack size reached during AST conversion',
        'Maximum AST nesting depth of 256 reached during AST conversion',
    ];
    $ok = get_class($e) === 'Error' && in_array($e->getMessage(), $allowed, true);
    echo $label, ': ', $ok ? 'ok' : (get_class($e) . ': ' . $e->getMessage()), "\n";
}

$ok = ast\parse_code('<?php $a' . str_repeat('+1', 50) . ';', 120);
var_dump($ok instanceof ast\Node);

$deepExpr = '<?php $a' . str_repeat('+1', 20000) . ';';
try {
    ast\parse_code($deepExpr, 120);
    echo "unexpected success (expr)\n";
} catch (Throwable $e) {
    checkDepthError($e, 'expr');
}

$deepCall = '<?php $a' . str_repeat('->f()', 20000) . ';';
try {
    ast\parse_code($deepCall, 120);
    echo "unexpected success (call)\n";
} catch (Throwable $e) {
    checkDepthError($e, 'call');
}

$deepRight = '<?php ' . str_repeat('$a ?? ', 3500) . '1;';
try {
    ast\parse_code($deepRight, 120);
    echo "unexpected success (right)\n";
} catch (Throwable $e) {
    checkDepthError($e, 'right');
}

$tmpFile = tempnam(sys_get_temp_dir(), 'php_ast_deep_');
file_put_contents($tmpFile, $deepExpr);
try {
    ast\parse_file($tmpFile, 120);
    echo "unexpected success (file)\n";
} catch (Throwable $e) {
    checkDepthError($e, 'file');
} finally {
    @unlink($tmpFile);
}

$nestedStmt = '<?php ' . str_repeat('{', 3500) . '$a = 1;' . str_repeat('}', 3500);
$stmtAst = ast\parse_code($nestedStmt, 120);
var_dump(
    $stmtAst instanceof ast\Node,
    $stmtAst->kind === ast\AST_STMT_LIST,
    count($stmtAst->children) === 1,
    $stmtAst->children[0]->kind === ast\AST_ASSIGN
);

$after = ast\parse_code('<?php $x = 1;', 120);
var_dump($after instanceof ast\Node);

?>
--EXPECT--
bool(true)
expr: ok
call: ok
right: ok
file: ok
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
