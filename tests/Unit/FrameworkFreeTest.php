<?php

declare(strict_types=1);

namespace IndianOpinion\AsciiSlugs\Tests\Unit;

use IndianOpinion\AsciiSlugs\Slugger;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * The library runs with no WordPress code loaded, through Composer or
 * through bootstrap.php alone.
 */
final class FrameworkFreeTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLibraryNeedsNoWordPress(): void
    {
        self::assertFalse(function_exists('add_filter'));
        self::assertFalse(function_exists('apply_filters'));
        self::assertSame('namaste-bharat', (new Slugger())->slug('नमस्ते भारत')->slug);
        self::assertFalse(function_exists('add_filter'));
    }

    /**
     * PCRE is the only extension the package may rely on (PRD section 10), so no
     * code calls ctype, mbstring or intl functions without checking first.
     * ctype is not declared in composer.json and can be missing.
     */
    public function testNoCtypeCalls(): void
    {
        $root = dirname(__DIR__, 2);
        $found = [];
        foreach (['src', 'plugin/src'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }
                foreach (token_get_all((string) file_get_contents($file->getPathname())) as $token) {
                    if (is_array($token) && $token[0] === T_STRING && str_starts_with(strtolower($token[1]), 'ctype_')) {
                        $found[] = substr($file->getPathname(), strlen($root) + 1) . ':' . $token[2] . ' ' . $token[1];
                    }
                }
            }
        }
        self::assertSame([], $found);
    }

    /**
     * The library through bootstrap.php in a PHP started with no php.ini
     * (php -n), which on most builds leaves out ctype and mbstring.
     */
    public function testLibraryRunsWithoutOptionalExtensions(): void
    {
        if (!function_exists('proc_open')) {
            self::markTestSkipped('proc_open is disabled.');
        }
        $code = 'require ' . var_export(dirname(__DIR__, 2) . '/bootstrap.php', true) . ';'
            . ' echo (new IndianOpinion\\AsciiSlugs\\Slugger())->slug("Caf\u{00E9} \u{0928}\u{092E}\u{0938}\u{094D}\u{0924}\u{0947} Москва")->slug;';
        $process = proc_open([PHP_BINARY, '-n', '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $out . $err);
        self::assertSame('cafe-namaste-moskva', $out);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBootstrapAutoloadsTheLibrary(): void
    {
        require dirname(__DIR__, 2) . '/bootstrap.php';
        self::assertTrue(class_exists(Slugger::class));
        self::assertSame('moskva', (new Slugger())->slug('Москва')->slug);
    }
}
