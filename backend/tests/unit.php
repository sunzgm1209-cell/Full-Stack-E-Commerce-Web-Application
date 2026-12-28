<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    $checks++;
}
$valid = ['display_name' => 'Nguyễn Minh An', 'email' => 'an@example.test', 'phone' => '0901234567', 'birthday' => '2000-02-29', 'address' => '', 'bio' => ''];
check(profile_errors($valid) === [], 'Vietnamese profile and leap day');
foreach (['display_name' => ' ', 'email' => 'not-an-email', 'phone' => '123', 'birthday' => '2001-02-29', 'address' => str_repeat('a', 256), 'bio' => str_repeat('a', 501)] as $field => $value) {
    check(isset(profile_errors(array_replace($valid, [$field => $value]))[$field]), 'reject invalid ' . $field);
}
check(isset(profile_errors(array_replace($valid, ['birthday' => '2999-01-01']))['birthday']), 'reject future birthday');
check(password_error('MyStrong@2026') === null, 'valid password');
foreach (['', 'shortA1', 'alllowercase123', 'ALLUPPERCASE123', 'NoDigitsHere', str_repeat('a', 65) . 'A1', "ValidPassword1\0", str_repeat('ế', 25) . 'Aa1'] as $password) {
    check(password_error($password) !== null, 'reject weak or oversized password');
}
check(positive_id('2') === 2 && positive_id('-1') === null && positive_id(['1']) === null, 'validate scalar IDs');
session_start();
$_SESSION['cart_token'] = str_repeat('a', 64);
clear_auth();
check(!isset($_SESSION['cart_token']) && isset($_SESSION['csrf']), 'logout isolates the next cart session');
session_destroy();
check(avatar_file('../../config/local.php') === null, 'avatar path traversal');
check(avatar_file(str_repeat('a', 32) . '.php') === null, 'avatar extension whitelist');
check(e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;', 'HTML escaping');
check(slug_value('Bàn phím NOVA K75') === 'ban-phim-nova-k75', 'Vietnamese SEO slug');
check(slug_value('!!!') === 'muc-noi-dung', 'slug fallback for punctuation');
check(safe_page_number('8') === 8 && safe_page_number('0') === 1, 'positive pagination bounds');
echo "PASS: {$checks} validation checks\n";
