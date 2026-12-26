<?php

function store_validated_upload(array $file, string $directory, array $allowedMimeTypes, int $maxBytes): string
{
    if (
        !isset($file['error'], $file['size'], $file['tmp_name'])
        || $file['error'] !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'])
        || $file['tmp_name'] === ''
        || (int) $file['size'] <= 0
        || (int) $file['size'] > $maxBytes
        || !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException('The uploaded file is missing, too large, or invalid.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = $allowedMimeTypes[$mimeType] ?? null;
    if (!is_string($extension)) {
        throw new RuntimeException('The uploaded file type is not allowed.');
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The upload directory is not available.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The uploaded file could not be stored.');
    }

    return $filename;
}

function store_admin_image_upload(array $file, string $folder): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!in_array($folder, ['services', 'categories', 'gallery'], true)) {
        throw new InvalidArgumentException('The image destination is invalid.');
    }

    $filename = store_validated_upload(
        $file,
        __DIR__ . '/../uploads/' . $folder,
        [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
        8 * 1024 * 1024
    );

    return 'uploads/' . $folder . '/' . $filename;
}

function remove_managed_upload(string $relativePath, string $folder): void
{
    if (!in_array($folder, ['services', 'categories', 'gallery', 'guest_lists', 'invitations'], true)) {
        throw new InvalidArgumentException('The upload destination is invalid.');
    }

    $prefix = 'uploads/' . $folder . '/';
    if (!str_starts_with($relativePath, $prefix)) {
        return;
    }

    $filename = substr($relativePath, strlen($prefix));
    if ($filename === '' || basename($filename) !== $filename) {
        return;
    }

    $uploadDirectory = realpath(__DIR__ . '/../uploads/' . $folder);
    $filePath = realpath(__DIR__ . '/../' . $relativePath);
    if (
        $uploadDirectory !== false
        && $filePath !== false
        && str_starts_with($filePath, $uploadDirectory . DIRECTORY_SEPARATOR)
        && is_file($filePath)
    ) {
        unlink($filePath);
    }
}
