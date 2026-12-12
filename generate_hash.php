<?php
$password_mutia = '110110';
$password_mely = '220220';
$password_alif = '330330';
$password_rifda = '440440';
$password_zuhroh = '550550';

$hash_mutia = password_hash($password_admin, PASSWORD_BCRYPT);
$hash_mely = password_hash($password_user, PASSWORD_BCRYPT);
$hash_alif = password_hash($password_user, PASSWORD_BCRYPT);
$hash_rifda = password_hash($password_user, PASSWORD_BCRYPT);
$hash_zuhroh = password_hash($password_user, PASSWORD_BCRYPT);

echo "Hash untuk '110110' (mutia): " . $hash_admin . "\n";
echo "Hash untuk '220220' (mely): " . $hash_user . "\n";
echo "Hash untuk '330330' (alif): " . $hash_admin . "\n";
echo "Hash untuk '440440' (rifda): " . $hash_user . "\n";
echo "Hash untuk '550550' (zuhroh): " . $hash_user . "\n";
?>