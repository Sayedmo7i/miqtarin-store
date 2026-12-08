<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Process;
use ZipArchive;

class BuildReleasePackageCommand extends Command
{
    protected $signature = 'muqtarin:build-release
        {--since= : Optional git ref (tag/commit/branch) to build a cumulative update zip of only changed files}
        {--output= : Output zip file path (defaults to storage/app/releases/muqtarin-release-<timestamp>.zip)}
        {--include-root=backend : Relative repo subdirectory to package (defaults to backend)}
        {--dry-run : List matched files without writing a zip archive}';

    protected $description = 'Build a clean full or cumulative deployment/update ZIP package excluding secrets, vendor, caches, and tests';

    /**
     * Normalized path prefixes/patterns excluded from deployment packages.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_PREFIXES = [
        '.git/',
        '.github/',
        'vendor/',
        'node_modules/',
        'tests/',
        'storage/logs/',
        'storage/framework/cache/',
        'storage/framework/sessions/',
        'storage/framework/views/',
        'storage/framework/testing/',
        'storage/app/releases/',
        'storage/app/public/',
        'public/storage/',
        'bootstrap/cache/',
    ];

    /**
     * Exact basenames excluded everywhere.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_BASENAMES = [
        '.env',
        '.env.local',
        '.env.production',
        '.env.testing',
        '.env.staging',
        '.phpunit.result.cache',
        '.DS_Store',
        'Thumbs.db',
    ];

    public function handle(): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('PHP ZipArchive extension (ext-zip) is required to build release packages.');

            return self::FAILURE;
        }

        $repoRoot = realpath(base_path('..')) ?: base_path();
        $includeRoot = trim((string) $this->option('include-root'), '/');
        $sourceRoot = $includeRoot !== '' && is_dir($repoRoot . '/' . $includeRoot)
            ? $repoRoot . '/' . $includeRoot
            : base_path();

        $since = trim((string) $this->option('since'));
        $mode = $since !== '' ? 'cumulative' : 'full';

        $files = $mode === 'cumulative'
            ? $this->collectChangedFilesSince($repoRoot, $includeRoot, $since)
            : $this->collectAllCleanFiles($sourceRoot);

        if ($files === null) {
            return self::FAILURE;
        }

        if ($files === []) {
            $this->warn('No eligible files found to package.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("Dry run ({$mode}): " . count($files) . ' files would be packaged.');
            foreach (array_slice($files, 0, 25) as $relPath) {
                $this->line('  + ' . $relPath);
            }
            if (count($files) > 25) {
                $this->line('  ... and ' . (count($files) - 25) . ' more files.');
            }

            return self::SUCCESS;
        }

        $outputPath = trim((string) $this->option('output'));
        if ($outputPath === '') {
            $timestamp = now()->format('Ymd-His');
            $suffix = $mode === 'cumulative' ? 'update' : 'full';
            $outputPath = storage_path("app/releases/muqtarin-{$suffix}-{$timestamp}.zip");
        }

        File::ensureDirectoryExists(dirname($outputPath));

        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Unable to open zip archive at [{$outputPath}].");

            return self::FAILURE;
        }

        $manifestFiles = [];
        foreach ($files as $relativePath => $absolutePath) {
            if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
                continue;
            }
            $zip->addFile($absolutePath, $relativePath);
            $manifestFiles[$relativePath] = hash_file('sha256', $absolutePath);
        }

        $manifest = [
            'product' => 'MUQTARIN Store',
            'mode' => $mode,
            'since' => $since !== '' ? $since : null,
            'git_commit' => $this->resolveGitHead($repoRoot),
            'generated_at' => now()->toIso8601String(),
            'file_count' => count($manifestFiles),
            'files' => $manifestFiles,
        ];

        $zip->addFromString(
            'muqtarin-release-manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
        $zip->close();

        $sizeKb = round((filesize($outputPath) ?: 0) / 1024, 1);
        $archiveHash = hash_file('sha256', $outputPath);

        $this->info("Clean {$mode} release package created:");
        $this->line("  Archive : {$outputPath}");
        $this->line('  Files   : ' . count($manifestFiles) . ' (+ manifest)');
        $this->line("  Size    : {$sizeKb} KB");
        $this->line("  SHA-256 : {$archiveHash}");

        return self::SUCCESS;
    }

    /**
     * Collect all clean files under sourceRoot, keyed by relative archive path.
     *
     * @return array<string, string>
     */
    private function collectAllCleanFiles(string $sourceRoot): array
    {
        $files = [];
        $sourceRootNormalized = rtrim(str_replace('\\', '/', $sourceRoot), '/');

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }

            $absPath = str_replace('\\', '/', $fileInfo->getPathname());
            $relPath = ltrim(substr($absPath, strlen($sourceRootNormalized)), '/');

            if ($this->shouldExclude($relPath)) {
                continue;
            }

            $files[$relPath] = $fileInfo->getPathname();
        }

        ksort($files);

        return $files;
    }

    /**
     * Collect added/modified files since a git ref, filtered through the clean exclusion rules.
     *
     * @return array<string, string>|null
     */
    private function collectChangedFilesSince(string $repoRoot, string $includeRoot, string $since): ?array
    {
        $process = new Process(['git', 'diff', '--name-only', '--diff-filter=ACMRTUXB', $since, 'HEAD'], $repoRoot);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('Failed to query git diff: ' . trim($process->getErrorOutput()));

            return null;
        }

        $prefix = $includeRoot !== '' ? $includeRoot . '/' : '';
        $files = [];

        foreach (preg_split('/\r?\n/', trim($process->getOutput())) as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }

            $relPath = $line;
            if ($prefix !== '') {
                if (! str_starts_with($line, $prefix)) {
                    continue;
                }
                $relPath = substr($line, strlen($prefix));
            }

            if ($this->shouldExclude($relPath)) {
                continue;
            }

            $absPath = $repoRoot . '/' . $line;
            if (is_file($absPath)) {
                $files[$relPath] = $absPath;
            }
        }

        ksort($files);

        return $files;
    }

    public function shouldExclude(string $relativePath): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($normalized === '') {
            return true;
        }

        $basename = basename($normalized);
        if (in_array($basename, self::EXCLUDED_BASENAMES, true)) {
            return true;
        }

        if (str_starts_with($basename, '.env.') && $basename !== '.env.example') {
            return true;
        }

        if (str_ends_with(strtolower($basename), '.log') || str_ends_with(strtolower($basename), '.zip')) {
            return true;
        }

        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if (str_starts_with($normalized, $prefix) || str_contains($normalized, '/' . $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function resolveGitHead(string $repoRoot): ?string
    {
        $process = new Process(['git', 'rev-parse', '--short', 'HEAD'], $repoRoot);
        $process->run();

        return $process->isSuccessful() ? trim($process->getOutput()) : null;
    }
}
