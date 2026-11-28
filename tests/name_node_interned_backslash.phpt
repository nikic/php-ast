--TEST--
Leading backslash stripping on interned FQ name string preserves zval refcounting
--SKIPIF--
<?php if (PHP_VERSION_ID < 70300) die('skip PHP >= 7.3 only'); ?>
--FILE--
<?php

require __DIR__ . '/../util.php';

$code = "<?php\n(<<<EOD\n\\\nEOD\n)();\n('\\foo')();\n";
$ast = ast\parse_code($code, 120);
echo ast_dump($ast, AST_DUMP_LINENOS), "\n";

$nameNode = $ast->children[0]->children['expr'];
$copy = $nameNode->children['name'];
$copy .= 'x';
$a = 'prefix_' . $nameNode->children['name'];
$b = $nameNode->children['name'] . '_suffix';
$c = 'again_' . $nameNode->children['name'];
var_dump($nameNode->children['name'], $copy, $a, $b, $c);

?>
--EXPECTF--
AST_STMT_LIST @ 1
    0: AST_CALL @ %d
        expr: AST_NAME @ 3
            flags: NAME_FQ (0)
            name: ""
        args: AST_ARG_LIST @ %d
    1: AST_CALL @ 6
        expr: AST_NAME @ 6
            flags: NAME_FQ (0)
            name: "foo"
        args: AST_ARG_LIST @ 6
string(0) ""
string(1) "x"
string(7) "prefix_"
string(7) "_suffix"
string(6) "again_"
