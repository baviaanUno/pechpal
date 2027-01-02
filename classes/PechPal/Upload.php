<?php

namespace PechPal;

/** Slaat gecontroleerde afbeeldingen veilig op in de map uploads/. */
class Upload
{
    const MAX_FILE_SIZE = 5242880;
    const MAX_SIGNATURE_SIZE = 1048576;
    const MIME_EXTENSIONS = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];

    public static function saveImage(mixed $file): string
    {
        if (!is_array($file)) {
            throw new \InvalidArgumentException("Kies een foto en een handtekening.");
        }

        $error = $file["error"] ?? null;
        if (!is_int($error) || $error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_NO_FILE) {
                throw new \InvalidArgumentException("Kies zowel een foto als een handtekening.");
            }
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new \InvalidArgumentException("Een bestand is te groot. De maximale grootte is 5 MB.");
            }
            throw new \InvalidArgumentException("De upload is mislukt. Kies een geldige afbeelding en probeer opnieuw.");
        }

        $temporaryPath = $file["tmp_name"] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new \InvalidArgumentException("De upload is ongeldig. Kies de afbeelding opnieuw.");
        }

        $size = filesize($temporaryPath);
        if ($size === false || $size === 0) {
            throw new \InvalidArgumentException("Het bestand is leeg of ongeldig.");
        }
        if ($size > self::MAX_FILE_SIZE) {
            throw new \InvalidArgumentException("Een bestand is te groot. De maximale grootte is 5 MB.");
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $image = @getimagesize($temporaryPath);
        if (
            !is_string($mime)
            || !isset(self::MIME_EXTENSIONS[$mime])
            || $image === false
            || image_type_to_mime_type($image[2]) !== $mime
        ) {
            throw new \InvalidArgumentException("Alleen geldige JPG-, PNG- of WebP-afbeeldingen zijn toegestaan.");
        }

        $filename = bin2hex(random_bytes(16)) . "." . self::MIME_EXTENSIONS[$mime];
        $destination = self::directory() . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new \RuntimeException("Het uploadbestand kon niet worden opgeslagen.");
        }

        return $filename;
    }

    public static function saveSignatureDataUrl(string $dataUrl): string
    {
        $prefix = "data:image/png;base64,";
        if (!str_starts_with($dataUrl, $prefix)) {
            throw new \InvalidArgumentException("Teken eerst een geldige handtekening.");
        }

        $encoded = substr($dataUrl, strlen($prefix));
        $maxEncodedLength = (int)ceil(self::MAX_SIGNATURE_SIZE / 3) * 4;
        if ($encoded === "" || strlen($encoded) > $maxEncodedLength) {
            throw new \InvalidArgumentException("De handtekening is leeg of te groot. Teken opnieuw.");
        }

        $contents = base64_decode($encoded, true);
        if ($contents === false || $contents === "") {
            throw new \InvalidArgumentException("De handtekening is ongeldig. Teken opnieuw.");
        }
        if (strlen($contents) > self::MAX_SIGNATURE_SIZE) {
            throw new \InvalidArgumentException("De handtekening is te groot. Teken opnieuw.");
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $image = @getimagesizefromstring($contents);
        if (
            $mime !== "image/png"
            || $image === false
            || image_type_to_mime_type($image[2]) !== $mime
        ) {
            throw new \InvalidArgumentException("De handtekening is ongeldig. Teken opnieuw.");
        }

        $filename = bin2hex(random_bytes(16)) . ".png";
        $destination = self::directory() . DIRECTORY_SEPARATOR . $filename;
        $bytesWritten = file_put_contents($destination, $contents, LOCK_EX);
        if ($bytesWritten !== strlen($contents)) {
            if (is_file($destination) && !unlink($destination)) {
                error_log("Een gedeeltelijk opgeslagen handtekening kon niet worden verwijderd.");
            }
            throw new \RuntimeException("De handtekening kon niet worden opgeslagen.");
        }

        return $filename;
    }

    public static function isValidFilename(string $filename): bool
    {
        return preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename) === 1;
    }

    public static function delete(string $filename): void
    {
        if (!self::isValidFilename($filename)) {
            throw new \InvalidArgumentException("Ongeldig uploadbestand.");
        }

        $path = self::directory() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && !unlink($path)) {
            throw new \RuntimeException("Het tijdelijke uploadbestand kon niet worden verwijderd.");
        }
    }

    private static function directory(): string
    {
        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "uploads";
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException("De uploadmap kon niet worden aangemaakt.");
        }
        return $directory;
    }
}
