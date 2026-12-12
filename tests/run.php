<?php
/**
 * Dependency-free tests for the parts of the plugin that don't need WordPress.
 *
 *   php tests/run.php
 *
 * @package Introtrace
 */

// The plugin files refuse to load outside WordPress; ABSPATH is what they look for.
define( 'ABSPATH', __DIR__ . '/' );

require __DIR__ . '/../includes/class-introtrace-validator.php';
require __DIR__ . '/../includes/class-introtrace-snippet.php';

$passed = 0;
$failed = 0;

function check( $name, $condition ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
		return;
	}
	++$failed;
	echo "FAIL: {$name}\n";
}

// 0. The dashboard script, its tag, or its URL gives the ID and host.
$ok_url = 'https://t.example.com/?cid=abc_123-XYZ';
$exp    = array( 'org_id' => 'abc_123-XYZ', 'host' => 't.example.com' );
check( 'extract from url', $exp === Introtrace_Validator::extract_from_script( $ok_url ) );
check( 'extract from script tag', $exp === Introtrace_Validator::extract_from_script( '<script>' . Introtrace_Snippet::build( $ok_url ) . '</script>' ) );
check( 'extract from inline code', $exp === Introtrace_Validator::extract_from_script( "(function(){})(window,document,\"{$ok_url}\")\n" ) );
check( 'extract default host', array( 'org_id' => '3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90', 'host' => 'cdn.introtrace.com' ) === Introtrace_Validator::extract_from_script( '<script>' . Introtrace_Snippet::build( 'https://cdn.introtrace.com/?cid=3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90' ) . '</script>' ) );
check( 'extract ignores bare id', null === Introtrace_Validator::extract_from_script( 'abc_123-XYZ' ) );
check( 'extract ignores host only', null === Introtrace_Validator::extract_from_script( 'https://cdn.introtrace.com' ) );
check( 'extract ignores short id', null === Introtrace_Validator::extract_from_script( 'https://t.example.com/?cid=abc' ) );
check( 'extract ignores non-string', null === Introtrace_Validator::extract_from_script( array( $ok_url ) ) );

// 1. Output matches the Introtrace dashboard's snippet byte for byte.
$fixtures = json_decode( file_get_contents( __DIR__ . '/fixtures/snippets.json' ), true );
check( 'fixtures load', is_array( $fixtures ) && count( $fixtures ) >= 4 );
foreach ( $fixtures as $url => $expected ) {
	check( 'snippet matches dashboard for ' . json_encode( $url ), Introtrace_Snippet::build( $url ) === $expected );
}

// 2. Script URL is built the way the dashboard builds it.
check( 'default url', 'https://cdn.introtrace.com/?cid=3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90' === Introtrace_Snippet::script_url( 'cdn.introtrace.com', '3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90' ) );
check( 'custom host url', 'https://t.example.com/?cid=abc_123-XYZ' === Introtrace_Snippet::script_url( 't.example.com', 'abc_123-XYZ' ) );

// 3. The URL can never close the script block or add a line separator.
$hostile = Introtrace_Snippet::build( "https://example.com/?cid=</script><script>alert(1)</script>\u{2028}" );
check( 'no raw </script in output', false === stripos( $hostile, '</script' ) );
check( 'no raw U+2028 in output', false === strpos( $hostile, "\u{2028}" ) );

// 4. Organization ID validation.
check( 'org id accepts uuid', '3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90' === Introtrace_Validator::normalize_org_id( ' 3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90 ' ) );
check( 'org id accepts underscores', 'abc_123-XYZ' === Introtrace_Validator::normalize_org_id( 'abc_123-XYZ' ) );
foreach ( array( '', 'short', 'has space in it', 'a/b/c/d/e/f/g/h', 'x"onload="1', '<script>alert(1)</script>', str_repeat( 'a', 65 ), null, array( 'a' ) ) as $bad ) {
	check( 'org id rejects ' . json_encode( $bad ), null === Introtrace_Validator::normalize_org_id( $bad ) );
}

// 5. Host validation.
check( 'empty host uses default', 'cdn.introtrace.com' === Introtrace_Validator::normalize_host( '' ) );
check( 'host lowercases', 't.example.com' === Introtrace_Validator::normalize_host( ' T.Example.COM ' ) );
check( 'host strips pasted url', 't.example.com' === Introtrace_Validator::normalize_host( 'https://t.example.com/' ) );
check( 'host strips trailing slash', 't.example.com' === Introtrace_Validator::normalize_host( 't.example.com/' ) );
check( 'host allows punycode tld', 'example.xn--p1ai' === Introtrace_Validator::normalize_host( 'example.xn--p1ai' ) );
foreach ( array( 'localhost', 'example', 't.example.com/path', 't.example.com:8080', 'bad host.com', 'ex ample.com', '-a.example.com', 'a..example.com', 'javascript:alert(1)', 'https://', '<b>.com' ) as $bad ) {
	check( 'host rejects ' . json_encode( $bad ), null === Introtrace_Validator::normalize_host( $bad ) );
}

echo "{$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
