<?php

declare(strict_types=1);

/**
 * @return array{ok: true}|array{ok: false, error: string, http_status: int}
 */
function rbim_inspect_logo_upload(?array $file, bool $required = true): array
{
    $uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => 'Choose an image file to upload.', 'http_status' => 400];
        }

        return ['ok' => true];
    }
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'The image must be 5 MB or smaller.', 'http_status' => 413];
    }
    if (!is_array($file) || $uploadError !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Choose an image file to upload.', 'http_status' => 400];
    }

    $maxLogoSize = 5 * 1024 * 1024;
    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = $temporaryPath !== '' && is_file($temporaryPath) ? filesize($temporaryPath) : 0;
    if (
        $temporaryPath === ''
        || !is_uploaded_file($temporaryPath)
        || $fileSize <= 0
        || $fileSize > $maxLogoSize
    ) {
        return ['ok' => false, 'error' => 'Logo must be a valid image no larger than 5 MB.', 'http_status' => 400];
    }

    $imageInfo = getimagesize($temporaryPath);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($temporaryPath);
    $allowedImageTypes = ['image/png' => true, 'image/jpeg' => true, 'image/webp' => true];
    if (
        $imageInfo === false
        || !isset($allowedImageTypes[$mimeType])
        || ($imageInfo['mime'] ?? '') !== $mimeType
        || $imageInfo[0] > 4096
        || $imageInfo[1] > 4096
        || ($imageInfo[0] * $imageInfo[1]) > 16000000
    ) {
        return ['ok' => false, 'error' => 'Use a PNG, JPG, or WebP image up to 4096 × 4096 pixels.', 'http_status' => 400];
    }

    return ['ok' => true];
}

/**
 * @return array{ok: true, logo_url: string, filename: string}|array{ok: false, error: string, http_status: int}
 */
function rbim_store_logo_upload(
    ?array $file,
    string $absoluteDirectory,
    string $relativeUrlPath,
    string $filenameWithoutExtension,
    bool $required = true
): array {
    $inspect = rbim_inspect_logo_upload($file, $required);
    if (!$inspect['ok']) {
        return ['ok' => false, 'error' => $inspect['error'], 'http_status' => $inspect['http_status']];
    }

    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'No logo file provided.', 'http_status' => 400];
    }

    $temporaryPath = (string) $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($temporaryPath);
    $allowedImageTypes = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    $extension = $allowedImageTypes[$mimeType];

    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        return ['ok' => false, 'error' => 'The logo upload directory could not be created.', 'http_status' => 500];
    }

    $filename = $filenameWithoutExtension . '.' . $extension;
    $destination = rtrim($absoluteDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        return ['ok' => false, 'error' => 'The logo could not be saved. Please try again.', 'http_status' => 500];
    }

    foreach (array_values($allowedImageTypes) as $oldExtension) {
        if ($oldExtension === $extension) {
            continue;
        }
        $oldLogo = rtrim($absoluteDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filenameWithoutExtension . '.' . $oldExtension;
        if (is_file($oldLogo) && !unlink($oldLogo)) {
            error_log('Unable to remove previous logo file: ' . $oldLogo);
        }
    }

    $logoVersion = hash_file('sha256', $destination);
    if ($logoVersion === false) {
        $logoVersion = filemtime($destination) . '-' . filesize($destination);
    }

    $relativeUrlPath = trim(str_replace('\\', '/', $relativeUrlPath), '/');
    $logoUrl = app_url($relativeUrlPath . '/' . $filename . '?v=' . $logoVersion);

    return ['ok' => true, 'logo_url' => $logoUrl, 'filename' => $filename];
}