<?php

namespace PechPal;

class Upload
{
    private const MAX_PICTURE_BYTES = 5242880;
    private const MAX_SIGNATURE_BYTES = 1048576;
    private const MAX_IMAGE_PIXELS = 20000000;
    private const MIME_EXTENSIONS = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];
    private const MIME_BY_EXTENSION = [
        "jpg" => "image/jpeg",
        "jpeg" => "image/jpeg",
        "png" => "image/png",
        "webp" => "image/webp",
    ];

    public static function save(mixed $file, string $kind): string
    {
        if (!in_array($kind, ["picture", "signature"], true)) {
            throw new \InvalidArgumentException("Ongeldig uploadtype.");
        }
        if (!is_array($file)) {
            throw new UploadException("Kies een foto en teken je handtekening.");
        }

        $error = $file["error"] ?? null;
        if (!is_int($error)) {
            throw new UploadException("Het bestand kon niet worden gecontroleerd.");
        }
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new UploadException($kind === "picture"
                ? "Kies een foto voor de afsluiting."
                : "Teken eerst je handtekening.");
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new UploadException("Het bestand is te groot.");
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new UploadException("Het bestand kon niet worden geüpload.");
        }

        $temporaryPath = $file["tmp_name"] ?? null;
        $reportedSize = $file["size"] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new UploadException("Het bestand kon niet worden gecontroleerd.");
        }

        $actualSize = @filesize($temporaryPath);
        $maxBytes = $kind === "picture" ? self::MAX_PICTURE_BYTES : self::MAX_SIGNATURE_BYTES;
        if (!is_int($reportedSize) || $reportedSize <= 0 || $actualSize === false || $actualSize <= 0) {
            throw new UploadException("Het bestand is leeg of ongeldig.");
        }
        if ($reportedSize > $maxBytes || $actualSize > $maxBytes) {
            $maxMegabytes = $kind === "picture" ? 5 : 1;
            throw new UploadException("Het bestand mag maximaal " . $maxMegabytes . " MB groot zijn.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporaryPath);
        $image = @getimagesize($temporaryPath);
        if (
            !is_string($mime)
            || !is_array($image)
            || !isset($image[0], $image[1])
            || ($image["mime"] ?? null) !== $mime
            || $image[0] <= 0
            || $image[1] <= 0
            || $image[0] * $image[1] > self::MAX_IMAGE_PIXELS
        ) {
            throw new UploadException("Kies een geldig afbeeldingsbestand.");
        }
        if ($kind === "signature" && $mime !== "image/png") {
            throw new UploadException("De handtekening moet als PNG worden verstuurd.");
        }
        if (!isset(self::MIME_EXTENSIONS[$mime])) {
            throw new UploadException("Gebruik voor de foto een JPG-, PNG- of WebP-bestand.");
        }
        $originalName = $file["name"] ?? null;
        $originalExtension = is_string($originalName)
            ? strtolower(pathinfo($originalName, PATHINFO_EXTENSION))
            : "";
        if ((self::MIME_BY_EXTENSION[$originalExtension] ?? null) !== $mime) {
            throw new UploadException("De bestandsnaam en inhoud komen niet overeen.");
        }

        $uploadDirectory = self::uploadDirectory();
        if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException("De uploadmap kon niet worden aangemaakt.");
        }

        $extension = self::MIME_EXTENSIONS[$mime];
        $fileName = bin2hex(random_bytes(16)) . "." . $extension;
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (file_exists($destination)) {
            throw new \RuntimeException("Er kon geen unieke bestandsnaam worden gemaakt.");
        }
        if (!@move_uploaded_file($temporaryPath, $destination)) {
            throw new \RuntimeException("Het geüploade bestand kon niet worden opgeslagen.");
        }
        if (!@chmod($destination, 0640)) {
            if (!@unlink($destination)) {
                error_log("Upload could not be removed after a permissions error: " . $destination);
            }
            throw new \RuntimeException("De bestandsrechten konden niet worden ingesteld.");
        }

        return "public/uploads/" . $fileName;
    }

    public static function delete(string $relativePath): void
    {
        if (preg_match("#\Apublic/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)\z#D", $relativePath) !== 1) {
            throw new \InvalidArgumentException("Ongeldig uploadpad.");
        }

        $filePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
            . str_replace("/", DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($filePath) && !@unlink($filePath)) {
            throw new \RuntimeException("Het geüploade bestand kon niet worden verwijderd.");
        }
    }

    private static function uploadDirectory(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "public" . DIRECTORY_SEPARATOR . "uploads";
    }
}
