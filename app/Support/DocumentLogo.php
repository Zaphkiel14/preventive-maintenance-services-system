<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The logo files of document templates: PNG or JPEG on the private local disk under generated names, one file per
 * template. A template without one prints the bundled seal.
 */
final class DocumentLogo
{
    /** The seal printed when a template has no logo, relative to public/. */
    public const DEFAULT = 'gbtrghsc_logo_print.png';

    private const DIRECTORY = 'document-logos';

    /** @var array<int, string> */
    private const EXTENSIONS = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'];

    /** IMAGETYPE_PNG or IMAGETYPE_JPEG judged by content, else null. */
    public static function imageType(string $contents): ?int
    {
        $info = @getimagesizefromstring($contents);

        return $info !== false && isset(self::EXTENSIONS[$info[2]]) ? $info[2] : null;
    }

    /** Write a new file and return its path. The contents must already be a PNG or JPEG. */
    public static function store(string $contents): string
    {
        $type = self::imageType($contents) ?? throw new InvalidArgumentException('The logo must be a PNG or JPEG image.');
        $path = self::DIRECTORY.'/'.Str::random(40).'.'.self::EXTENSIONS[$type];

        if (! Storage::disk('local')->put($path, $contents)) {
            throw new InvalidArgumentException('The logo could not be saved.');
        }

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    /** A second file with the same picture, or null when there is nothing to copy. */
    public static function copy(?string $path): ?string
    {
        $contents = self::read($path);

        return $contents === null || self::imageType($contents) === null ? null : self::store($contents);
    }

    /** The picture as a data URI: the stored file, else the bundled seal; null when neither can be read. */
    public static function dataUri(?string $path): ?string
    {
        $contents = self::read($path);

        if ($contents === null && is_file(public_path(self::DEFAULT))) {
            $contents = (string) file_get_contents(public_path(self::DEFAULT));
        }

        return $contents === null ? null : self::encode($contents);
    }

    /** Image contents as a data URI, or null when they are not a PNG or JPEG. */
    public static function encode(string $contents): ?string
    {
        $type = self::imageType($contents);

        return $type === null ? null : 'data:'.image_type_to_mime_type($type).';base64,'.base64_encode($contents);
    }

    private static function read(?string $path): ?string
    {
        return $path !== null && Storage::disk('local')->exists($path) ? Storage::disk('local')->get($path) : null;
    }
}
