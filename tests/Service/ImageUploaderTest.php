<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Exception\UploadException;
use App\Service\ImageUploader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Upload zdjęcia wina bez prawdziwego żądania HTTP: is_uploaded_file i move_uploaded_file są podmienione,
 * a obrazy powstają w teście bajt po bajcie (bez rozszerzenia GD), więc testy działają tak samo w CI.
 */
final class ImageUploaderTest extends TestCase
{
    private string $workDir;
    private string $uploadDir;

    protected function setUp(): void
    {
        $this->workDir = sys_get_temp_dir() . '/vinokeep-upload-' . bin2hex(random_bytes(4));
        $this->uploadDir = $this->workDir . '/uploads/wines';
        mkdir($this->workDir, 0777, true);
    }

    protected function tearDown(): void
    {
        // dwa osobne wzorce zamiast GLOB_BRACE, którego nie ma w PHP na Alpine (musl)
        foreach ([...(glob($this->workDir . '/*') ?: []), ...(glob($this->uploadDir . '/*') ?: [])] as $path) {
            is_file($path) && unlink($path);
        }
        @rmdir($this->uploadDir);
        @rmdir($this->workDir . '/uploads');
        @rmdir($this->workDir);
    }

    private function uploader(bool $fromUpload = true): ImageUploader
    {
        return new ImageUploader(
            $this->uploadDir,
            static fn (string $path): bool => $fromUpload && is_file($path),
            static fn (string $from, string $to): bool => rename($from, $to),
        );
    }

    /** Element $_FILES dla pliku o podanej zawartości i nazwie od użytkownika. */
    private function file(string $bytes, string $name, int $error = UPLOAD_ERR_OK): array
    {
        $path = $this->workDir . '/php' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($path, $bytes);

        return ['name' => $name, 'type' => 'image/png', 'tmp_name' => $path, 'error' => $error, 'size' => strlen($bytes)];
    }

    /** Poprawny PNG z jednym pikselem na wiersz (filtr 0, szary 8-bit), o podanych wymiarach. */
    private static function png(int $width = 2, int $height = 2): string
    {
        $chunk = static fn (string $type, string $data): string =>
            pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $raw = str_repeat("\0" . str_repeat("\x80", $width), $height);

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress($raw))
            . $chunk('IEND', '');
    }

    /** Minimalny nagłówek JPEG (SOI, APP0 JFIF, SOF0 z wymiarami); getimagesize i finfo czytają tylko go. */
    private static function jpeg(int $width = 2, int $height = 2): string
    {
        $app0 = "\xFF\xE0" . pack('n', 16) . "JFIF\0\x01\x01\0" . pack('nn', 1, 1) . "\0\0";
        $sof0 = "\xFF\xC0" . pack('n', 11) . "\x08" . pack('nn', $height, $width) . "\x01\x01\x11\x00";

        return "\xFF\xD8" . $app0 . $sof0 . "\xFF\xD9";
    }

    public function testPngWithPngExtensionIsAccepted(): void
    {
        $this->assertSame('png', $this->uploader()->validate($this->file(self::png(), 'butelka.png')));
    }

    public function testJpegIsAcceptedWithEitherJpegExtension(): void
    {
        $this->assertSame('jpg', $this->uploader()->validate($this->file(self::jpeg(), 'butelka.jpg')));
        $this->assertSame('jpg', $this->uploader()->validate($this->file(self::jpeg(), 'BUTELKA.JPEG')));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function rejectedFiles(): iterable
    {
        yield 'PNG udający JPEG' => [self::png(), 'butelka.jpg', 'invalid_extension'];
        yield 'obraz z rozszerzeniem .php' => [self::png(), 'shell.php', 'invalid_extension'];
        yield 'plik bez rozszerzenia' => [self::png(), 'butelka', 'invalid_extension'];
        yield 'skrypt PHP nazwany .png' => ["<?php system(\$_GET['c']);", 'butelka.png', 'invalid_type'];
        yield 'GIF nazwany .png' => ["GIF89a\x01\x00\x01\x00\x00\x00\x00;", 'butelka.png', 'invalid_type'];
        yield 'pusty plik' => ['', 'butelka.png', 'invalid_image'];
        yield 'za duża szerokość' => [self::png(ImageUploader::MAX_SIDE + 1, 1), 'butelka.png', 'invalid_image'];
        yield 'za dużo pikseli' => [self::jpeg(5000, 5000), 'butelka.jpg', 'invalid_image'];
    }

    #[DataProvider('rejectedFiles')]
    public function testFileIsRejectedWithReason(string $bytes, string $name, string $reason): void
    {
        try {
            $this->uploader()->validate($this->file($bytes, $name));
            $this->fail('Expected UploadException ' . $reason);
        } catch (UploadException $exception) {
            $this->assertSame($reason, $exception->reason);
        }
    }

    public function testFileOverTwoMegabytesIsTooLarge(): void
    {
        $bytes = self::png() . str_repeat("\0", ImageUploader::MAX_BYTES);

        try {
            $this->uploader()->validate($this->file($bytes, 'butelka.png'));
            $this->fail('Expected too_large');
        } catch (UploadException $exception) {
            $this->assertSame('too_large', $exception->reason);
        }
    }

    public function testPhpSizeLimitErrorIsReportedAsTooLarge(): void
    {
        $this->expectExceptionObject(new UploadException('too_large'));

        $this->uploader()->validate($this->file(self::png(), 'butelka.png', UPLOAD_ERR_INI_SIZE));
    }

    public function testInterruptedUploadFails(): void
    {
        try {
            $this->uploader()->validate($this->file(self::png(), 'butelka.png', UPLOAD_ERR_PARTIAL));
            $this->fail('Expected upload_failed');
        } catch (UploadException $exception) {
            $this->assertSame('upload_failed', $exception->reason);
        }
    }

    public function testFileThatDidNotComeFromThisRequestIsRejected(): void
    {
        try {
            $this->uploader(fromUpload: false)->validate($this->file(self::png(), 'butelka.png'));
            $this->fail('Expected upload_failed');
        } catch (UploadException $exception) {
            $this->assertSame('upload_failed', $exception->reason);
        }
    }

    public function testStoredFileGetsRandomNameAndOnlyRelativePathIsReturned(): void
    {
        $first = $this->uploader()->store($this->file(self::png(), '../../etc/butelka.php.png'));
        $second = $this->uploader()->store($this->file(self::jpeg(), 'butelka.jpg'));

        $this->assertMatchesRegularExpression(ImageUploader::PATH_PATTERN, $first);
        $this->assertMatchesRegularExpression(ImageUploader::PATH_PATTERN, $second);
        $this->assertStringEndsWith('.png', $first);
        $this->assertStringEndsWith('.jpg', $second);
        $this->assertStringNotContainsString('butelka', $first);
        $this->assertNotSame(pathinfo($first, PATHINFO_FILENAME), pathinfo($second, PATHINFO_FILENAME));
        $this->assertFileExists($this->uploadDir . '/' . basename($first));
        $this->assertFileExists($this->uploadDir . '/' . basename($second));
    }

    public function testRejectedFileIsNotStored(): void
    {
        try {
            $this->uploader()->store($this->file('<?php echo 1;', 'butelka.png'));
        } catch (UploadException) {
        }

        $this->assertSame([], glob($this->uploadDir . '/*') ?: []);
    }

    public function testDeleteRemovesStoredFile(): void
    {
        $path = $this->uploader()->store($this->file(self::png(), 'butelka.png'));

        $this->uploader()->delete($path);

        $this->assertFileDoesNotExist($this->uploadDir . '/' . basename($path));
    }

    public function testDeleteIgnoresPathsOfAnotherShape(): void
    {
        $outside = $this->workDir . '/secret.png';
        file_put_contents($outside, 'x');

        $uploader = $this->uploader();
        $uploader->delete('uploads/wines/../secret.png');
        $uploader->delete('../secret.png');
        $uploader->delete('uploads/wines/' . str_repeat('a', 32) . '.php');
        $uploader->delete(null);

        $this->assertFileExists($outside);
    }

    public function testEmptyFileFieldIsNotASubmission(): void
    {
        $this->assertFalse(ImageUploader::wasSubmitted(['error' => UPLOAD_ERR_NO_FILE]));
        $this->assertFalse(ImageUploader::wasSubmitted(null));
        $this->assertFalse(ImageUploader::wasSubmitted('photo.png'));
        $this->assertTrue(ImageUploader::wasSubmitted(['error' => UPLOAD_ERR_OK]));
    }
}
