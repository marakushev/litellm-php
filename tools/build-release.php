<?php

declare(strict_types=1);

// Builds local, reviewable release directories. Does not publish or modify Git.
$version = $argv[1] ?? '';
if (!preg_match('/^0\.[0-9]+\.[0-9]+(?:-[a-zA-Z0-9.-]+)?$/D', $version)) {
    fwrite(STDERR, "Usage: php tools/build-release.php 0.1.0\n");
    exit(1);
}
$root = dirname(__DIR__);
$copyTree = static function (string $source, string $target) use (&$copyTree): void {
    if (is_dir($source)) {
        if (!is_dir($target) && !mkdir($target, 0777, true) && !is_dir($target)) {
            throw new RuntimeException('Cannot create ' . $target);
        }
        foreach (new DirectoryIterator($source) as $entry) {
            if (!$entry->isDot()) {
                $copyTree($entry->getPathname(), $target . '/' . $entry->getFilename());
            }
        }
    } elseif (!copy($source, $target)) {
        throw new RuntimeException('Cannot copy ' . $source);
    }
};
foreach (['client', 'bundle'] as $package) {
    $destination = $root . '/dist/' . $package;
    if (file_exists($destination)) {
        throw new RuntimeException('Release directory already exists: ' . $destination . '. Move it before building again.');
    }
    $copyTree($root . '/packages/' . $package . '/src', $destination . '/src');
    foreach (['README.md', 'LICENSE', 'composer.json'] as $file) {
        $copyTree($root . '/packages/' . $package . '/' . $file, $destination . '/' . $file);
    }
    $copyTree($root . '/docs', $destination . '/docs');
    $copyTree($root . '/CHANGELOG.md', $destination . '/CHANGELOG.md');
    $manifestPath = $destination . '/composer.json';
    $manifest = json_decode(file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
    $manifest['version'] = $version; // Standalone archives carry a version; source packages use Git tags.
    if ($package === 'bundle') {
        $manifest['require']['litellm-php/client'] = '^' . $version;
    }
    file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
echo "Built client and bundle $version in dist/. No files were published.\n";
