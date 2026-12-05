<?php

/**
 * Measures the first slug in a request, the way docs/ARCHITECTURE.md
 * section 5 reports it. Run it from a git clone; it needs no Composer.
 *
 * 1. Serve it with PHP's built-in server, so OPcache keeps the compiled
 *    files between requests (leave out intl to match the published figures):
 *
 *        php -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.jit=off \
 *            -S 127.0.0.1:8080 examples/benchmark-request.php
 *
 * 2. Request it many times; each request is one sample, as one JSON line:
 *
 *        curl -s http://127.0.0.1:8080/ > /dev/null
 *        for i in $(seq 300); do curl -s http://127.0.0.1:8080/; done > timings.jsonl
 *
 * 3. Summarise (minimum and median of each figure, in milliseconds):
 *
 *        php examples/benchmark-request.php timings.jsonl
 *
 * The title is 200 code points of Devanagari news words. The split timing
 * loads the Devanagari table through the internal loader on purpose, to
 * separate its cost from the engine's; that class is not public API.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use IndianOpinion\AsciiSlugs\Internal\TableLoader;
use IndianOpinion\AsciiSlugs\Slugger;

if (PHP_SAPI === 'cli') {
    $file = $argv[1] ?? '';
    $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
    if ($lines === false || $lines === []) {
        fwrite(STDERR, "Usage: php examples/benchmark-request.php timings.jsonl (see the docblock)\n");
        exit(1);
    }
    // Count only the lines that decoded to a sample: a server error page is
    // HTML, one line per tag, and must not pass for requests.
    $columns = [];
    $samples = 0;
    foreach ($lines as $line) {
        $row = json_decode($line, true);
        if (!is_array($row)) {
            continue;
        }
        $samples++;
        foreach ($row as $key => $value) {
            if (is_int($value) || is_float($value)) {
                $columns[$key][] = (float) $value;
            }
        }
    }
    $skipped = count($lines) - $samples;
    if ($samples === 0) {
        fwrite(STDERR, sprintf("No timing rows in %s: %d lines, none of them JSON. Check the server's output.\n", $file, count($lines)));
        exit(1);
    }
    $note = $skipped > 0 ? sprintf(' (%d %s skipped: not JSON)', $skipped, $skipped === 1 ? 'line' : 'lines') : '';
    printf("%d requests, PHP %s%s\n", $samples, PHP_VERSION, $note);
    foreach ($columns as $key => $values) {
        sort($values);
        $n = count($values);
        $median = $n % 2 === 1 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
        printf("%-34s min %6.3f ms   median %6.3f ms\n", $key, $values[0], $median);
    }
    exit(0);
}

$words = [
    'सरकार', 'ने', 'आज', 'राजधानी', 'में', 'नई', 'शिक्षा', 'नीति', 'की', 'घोषणा',
    'करते', 'हुए', 'कहा', 'कि', 'देश', 'के', 'सभी', 'राज्यों', 'विद्यालयों', 'और',
    'विश्वविद्यालयों', 'मंत्रालय', 'प्रधानमंत्री', 'चुनाव', 'आयोग', 'किसान', 'आंदोलन', 'बजट',
    'अर्थव्यवस्था', 'स्वास्थ्य',
];
$title = static function (int $offset) use ($words): string {
    $text = '';
    for ($i = $offset; preg_match_all('/./us', $text) < 200; $i++) {
        $text .= $words[$i % count($words)] . ' ';
    }
    return (string) preg_replace('/^(.{200}).*$/us', '$1', $text);
};
$first = $title(0);
$second = $title(7);
$mode = isset($_GET['split']) ? 'split' : 'whole';

$ms = static fn (int $from, int $to): float => round(($to - $from) / 1e6, 4);
$out = [];
if ($mode === 'split') {
    $t0 = hrtime(true);
    (new TableLoader())->load('devanagari');
    $t1 = hrtime(true);
    $slugger = new Slugger();
    $t2 = hrtime(true);
    $slugger->slug($first);
    $t3 = hrtime(true);
    $out = [
        'table_load' => $ms($t0, $t1),
        'construct' => $ms($t1, $t2),
        'first_slug_table_already_loaded' => $ms($t2, $t3),
    ];
} else {
    $t0 = hrtime(true);
    $slugger = new Slugger();
    $slugger->slug($first);
    $t1 = hrtime(true);
    $slugger->slug($second);
    $t2 = hrtime(true);
    $out = [
        'first_slug_with_construct' => $ms($t0, $t1),
        'second_slug_table_loaded' => $ms($t1, $t2),
    ];
}
$out['opcache'] = function_exists('opcache_get_status') && is_array(opcache_get_status(false)) ? 'on' : 'off';
$out['intl'] = extension_loaded('intl') ? 'on' : 'off';

header('Content-Type: application/json');
echo json_encode($out), "\n";
