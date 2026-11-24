<?php

require_once __DIR__ . '/../class/crud.php';
require_once __DIR__ . '/../configs/configs.php';

class ImageService
{
    private CRUD $crud;
    private ?string $createdFile = null;

    public function __construct(CRUD $crud)
    {
        $this->crud = $crud;
    }

    public function upload(array $file): int
    {
        $this->validate($file);

        // Hash the actual file contents
        $hash = hash_file('sha256', $file['tmp_name']);

        // Create upload directory
        if (!is_dir(IMAGE_UPLOAD_DIR) && !mkdir(IMAGE_UPLOAD_DIR, 0755, true) && !is_dir(IMAGE_UPLOAD_DIR)) {
            throw new Exception("Could not create the image upload directory.");
        }

        // Get extension from MIME type
        $extension = $this->getExtension($file['tmp_name']);

        // Use hash as filename
        $filename = $hash . '_' . bin2hex(random_bytes(8)) . '.' . $extension;

        $destination = IMAGE_UPLOAD_DIR . $filename;

        // Save physical file
        if (!move_uploaded_file(
            $file['tmp_name'],
            $destination
        )) {
            throw new Exception("Could not save image.");
        }

        $this->createdFile = $destination;
        // The unique hash serializes concurrent uploads of identical content.
        $this->crud->query(
            'INSERT INTO images (filename, sha256, image_count) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), image_count = image_count + 1',
            [$filename, $hash]
        );
        $id = (int) $this->crud->lastInsertId();
        $image = $this->crud->query('SELECT filename FROM images WHERE id = ?', [$id], true);
        if ($image['filename'] !== $filename) {
            $this->discardCreatedFile();
        }
        return $id;
    }

    // Called on rollback; only this upload's unique physical file can be removed.
    public function discardCreatedFile(): void
    {
        if ($this->createdFile !== null && is_file($this->createdFile)) {
            unlink($this->createdFile);
        }
        $this->createdFile = null;
    }

    private function validate(array $file): void
    {
        if (
            !isset($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            throw new Exception("Image upload failed.");
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || !@getimagesize($file['tmp_name'])) {
            throw new Exception('Invalid image upload.');
        }

        if (filesize($file['tmp_name']) > IMAGE_MAX_SIZE) {
            throw new Exception(
                "Image size must be less than 5 MB."
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file(
            $file['tmp_name']
        );

        if (!in_array(
            $mimeType,
            ALLOWED_IMAGE_TYPES,
            true
        )) {
            throw new Exception("Invalid image type.");
        }
    }

    private function getExtension(string $filePath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file($filePath);

        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',

            default => throw new Exception(
                "Unsupported image type."
            )
        };
    }
}
