<?php

// app/Services/SitePictures.php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Every picture the site's own code uses, and where. Read from the source each
 * time, so a picture added to a page is in the list without anyone adding it.
 * Pictures put in through admin (a group email) are not in the code, so are
 * not here.
 */
class SitePictures
{
    public const GROUPS = [
        'photos' => 'Photos and pictures',
        'backgrounds' => 'Backgrounds',
        'awards' => 'Certificates and awards',
        'logos' => 'Logos',
    ];

    /** Used on more pages than this, it just says "Most pages". */
    private const MOST_PAGES = 10;

    private const TYPES = '(?:jpe?g|png|webp)';

    /** Pictures written in a data file: what shows them. */
    public const DATA_FILES = [
        'data/diplomas.ts' => 'Success Stories',
        'data/emailSections.ts' => 'Group emails',
        'data/examFees.ts' => 'Exam Fees',
        'data/whatsNew.ts' => 'Homepage',
    ];

    /** @var array<string, string> path under resources/js => contents */
    private array $files = [];

    /** @return array<int, array{name: string, url: string, group: string, usedOn: array<int, string>}> */
    public function all(): array
    {
        $this->files = $this->sourceFiles();
        $found = [];

        foreach ($this->files as $path => $source) {
            foreach ($this->picturesIn($source) as $url) {
                $found[$url] = array_merge($found[$url] ?? [], $this->placesUsing($path));
            }
        }

        foreach (File::isDirectory(resource_path('views')) ? File::allFiles(resource_path('views')) : [] as $file) {
            foreach ($this->picturesIn($file->getContents()) as $url) {
                $found[$url][] = str_contains($file->getPathname(), 'mail') ? 'Emails' : 'Link previews';
            }
        }

        return collect($found)
            ->map(fn (array $places, string $url) => [
                'name' => urldecode(basename($url)),
                'url' => $url,
                'group' => $this->group(basename($url)),
                'usedOn' => $this->tidy($places),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    private function sourceFiles(): array
    {
        if (! File::isDirectory(resource_path('js'))) {
            return [];
        }

        return collect(File::allFiles(resource_path('js')))
            ->filter(fn ($file) => in_array($file->getExtension(), ['vue', 'ts'], true))
            ->mapWithKeys(fn ($file) => [str_replace('\\', '/', $file->getRelativePathname()) => $file->getContents()])
            ->all();
    }

    /** @return array<int, string> full addresses */
    private function picturesIn(string $source): array
    {
        $types = self::TYPES;
        $urls = [];

        // Written out in full.
        preg_match_all("~https://[^\\s\"'`<>$]+?\\.{$types}~", $source, $full);
        $urls = [...$urls, ...$full[0]];

        // `${PHOTO_BASE}name.jpg`, with the base in the same file.
        preg_match_all("~\\$\\{(\\w+)\\}([^\\s\"'`<>$]+?\\.{$types})~", $source, $joined, PREG_SET_ORDER);
        foreach ($joined as [, $base, $name]) {
            if (preg_match("~\\b{$base} = ['\"`](https://[^'\"`]+)~", $source, $address)) {
                $urls[] = $address[1].$name;
            }
        }

        // MyPhotoSection is given the name alone.
        if (preg_match("~PHOTO_BASE = '([^']+)'~", $this->files['components/reusables/MyPhotoSection.vue'] ?? '', $base)) {
            preg_match_all("~<MyPhotoSection\\b[^>]*?\\bimage=\"([^\"/]+\\.{$types})\"~", $source, $sections);
            $urls = [...$urls, ...array_map(fn ($name) => $base[1].$name, $sections[1])];
        }

        // In the site's own public folder.
        preg_match_all("~[\"'`](/?images/[^\"'`]+?\\.{$types})[\"'`]~", $source, $local);
        foreach ($local[1] as $path) {
            if (is_file(public_path($path))) {
                $urls[] = '/'.ltrim($path, '/');
            }
        }

        // The site's own address in front of a public picture is the same picture.
        return array_values(array_unique(array_map(fn ($url) => preg_replace('~^https://musicexams\.help(?=/images/)~', '', $url), $urls)));
    }

    /** @return array<int, string> */
    private function placesUsing(string $path): array
    {
        if (str_ends_with($path, '.ts')) {
            return [self::DATA_FILES[$path] ?? Str::headline(basename($path, '.ts'))];
        }

        // Up through the components to the pages that show this one.
        $seen = [$path => true];
        $queue = [$path];
        $pages = [];

        while ($current = array_shift($queue)) {
            if (str_starts_with($current, 'pages/')) {
                $pages[] = $this->pageName($current);

                continue;
            }

            foreach ($this->files as $other => $source) {
                if (! isset($seen[$other]) && str_ends_with($other, '.vue') && str_contains($source, "@/{$current}'")) {
                    $seen[$other] = true;
                    $queue[] = $other;
                }
            }
        }

        return $pages ?: [Str::headline(basename($path, '.vue'))];
    }

    private function pageName(string $path): string
    {
        $parts = explode('/', substr($path, strlen('pages/'), -strlen('.vue')));
        $name = end($parts) === 'Index' ? $parts[count($parts) - 2] : end($parts);

        if ($parts[0] === 'admin') {
            return 'Admin: '.Str::headline($name);
        }

        return $name === 'Welcome' ? 'Homepage' : Str::headline($name);
    }

    /**
     * @param  array<int, string>  $places
     * @return array<int, string>
     */
    private function tidy(array $places): array
    {
        $places = array_values(array_unique($places));
        sort($places);

        return count($places) > self::MOST_PAGES ? ['Most pages'] : $places;
    }

    private function group(string $name): string
    {
        return match (true) {
            preg_match('/logo|icon/i', $name) === 1 => 'logos',
            preg_match('/^(cert|award|highest|three-tier)/i', $name) === 1 => 'awards',
            preg_match('/^blue_|_bg/i', $name) === 1 => 'backgrounds',
            default => 'photos',
        };
    }
}
