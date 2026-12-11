<?php

/**
 * Builds the installable ZIPs.
 *
 *   php build/build.php
 *
 * Result: build/dist/pkg_coursemanager-<version>.zip (install this one in Joomla)
 *         build/dist/packages/<extension>.zip      (single extensions)
 *
 * Uses ZipArchive when the PHP zip extension is loaded, otherwise the Windows bsdtar (tar.exe -a).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$src  = $root . '/src';
$dist = $root . '/build/dist';
$pkg  = 'pkg_coursemanager';

// The extensions are published to the Joomla community: no operator-specific names in src/.
$forbidden = getenv('CM_FORBIDDEN_TERMS') ?: (is_file("$root/.forbidden-terms") ? trim(file_get_contents("$root/.forbidden-terms")) : '');
$terms     = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $forbidden))));
// Lines starting with "!" are allowed strings (e.g. the public repository owner) that are ignored by the check.
$allowed   = array_map(static fn ($t) => substr($t, 1), array_filter($terms, static fn ($t) => $t[0] === '!'));
$terms     = array_values(array_filter($terms, static fn ($t) => $t[0] !== '!'));

if ($terms) {
    $hits = [];

    foreach (listFiles($src) as $relative) {
        $content = str_ireplace($allowed, '', file_get_contents("$src/$relative"));

        foreach ($terms as $term) {
            if (mb_stripos($relative, $term) !== false || mb_stripos($content, $term) !== false) {
                $hits[] = "src/$relative ($term)";
            }
        }
    }

    if ($hits) {
        fwrite(STDERR, "Abbruch – betreiberspezifische Begriffe in src/ gefunden:\n  " . implode("\n  ", $hits) . "\n");
        exit(1);
    }
}

$manifest = simplexml_load_file("$src/$pkg/$pkg.xml");
$version  = (string) $manifest->version;

removeDir($dist);
mkdir("$dist/packages", 0777, true);

// 1. Every extension listed in the package manifest.
foreach ($manifest->files->file as $file) {
    $id = (string) $file['id'];

    if (!is_dir("$src/$id")) {
        fwrite(STDERR, "Fehlt: src/$id\n");
        exit(1);
    }

    makeZip("$src/$id", "$dist/packages/" . (string) $file);
    echo "  packages/$file\n";
}

// 2. The package itself: manifest, script, language + packages/.
$staging = "$dist/_pkg";
copyDir("$src/$pkg", $staging);
copyDir("$dist/packages", "$staging/packages");
makeZip($staging, "$dist/$pkg-$version.zip");
removeDir($staging);

// 3. Update server file (served from the main branch of the public repository).
$repo    = 'froemer4773/joomla-coursemanager';
$zipName = "$pkg-$version.zip";
$sha512  = hash_file('sha512', "$dist/$zipName");
$updates = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<updates>
    <update>
        <name>Course Manager</name>
        <description>Course and booking management for Joomla (component, module, content plugin)</description>
        <element>$pkg</element>
        <type>package</type>
        <version>$version</version>
        <client>site</client>
        <infourl title="Course Manager $version">https://github.com/$repo/releases/tag/v$version</infourl>
        <downloads>
            <downloadurl type="full" format="zip">https://github.com/$repo/releases/download/v$version/$zipName</downloadurl>
        </downloads>
        <sha512>$sha512</sha512>
        <tags>
            <tag>stable</tag>
        </tags>
        <maintainer>CourseManager Contributors</maintainer>
        <maintainerurl>https://github.com/$repo</maintainerurl>
        <targetplatform name="joomla" version="6\.[2-9]" />
        <php_minimum>8.3</php_minimum>
    </update>
</updates>

XML;
file_put_contents("$dist/updates.xml", $updates);

echo "Fertig: build/dist/$pkg-$version.zip\n";

function makeZip(string $dir, string $target): void
{
    $files = listFiles($dir);

    if (class_exists(ZipArchive::class)) {
        $zip = new ZipArchive();
        $zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $relative) {
            $zip->addFile("$dir/$relative", $relative);
        }

        $zip->close();

        return;
    }

    $tar = getenv('SystemRoot') . '\\System32\\tar.exe';

    if (!is_file($tar)) {
        fwrite(STDERR, "Weder PHP-zip noch tar.exe gefunden.\n");
        exit(1);
    }

    $entries = array_values(array_filter(scandir($dir), static fn ($e) => $e !== '.' && $e !== '..'));
    $command = escapeshellarg($tar) . ' -a -c -f ' . escapeshellarg($target) . ' --exclude=.gitkeep -C ' . escapeshellarg($dir);

    foreach ($entries as $entry) {
        $command .= ' ' . escapeshellarg($entry);
    }

    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        fwrite(STDERR, "tar fehlgeschlagen für $target\n");
        exit(1);
    }
}

/**
 * @return list<string> relative paths, without .gitkeep
 */
function listFiles(string $dir): array
{
    $result   = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file->getFilename() === '.gitkeep') {
            continue;
        }

        $result[] = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
    }

    sort($result);

    return $result;
}

function copyDir(string $from, string $to): void
{
    foreach (listFiles($from) as $relative) {
        $target = "$to/$relative";

        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0777, true);
        }

        copy("$from/$relative", $target);
    }
}

function removeDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($dir);
}
