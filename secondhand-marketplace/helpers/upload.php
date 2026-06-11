<?php

function uploadImage($file, $targetDir)
{
  if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
    return [
      'success' => false,
      'message' => 'File gagal diupload.'
    ];
  }

  $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
  $maxSize = 2 * 1024 * 1024; // 2 MB

  $originalName = $file['name'];
  $fileSize = $file['size'];
  $tmpName = $file['tmp_name'];

  $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

  if (!in_array($extension, $allowedExtensions)) {
    return [
      'success' => false,
      'message' => 'Format file tidak valid. Gunakan JPG, JPEG, PNG, atau WEBP.'
    ];
  }

  if ($fileSize > $maxSize) {
    return [
      'success' => false,
      'message' => 'Ukuran file maksimal 2 MB.'
    ];
  }

  $mimeType = mime_content_type($tmpName);
  $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

  if (!in_array($mimeType, $allowedMimeTypes)) {
    return [
      'success' => false,
      'message' => 'Tipe file tidak valid.'
    ];
  }

  if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
  }

  $newFileName = uniqid('img_', true) . '.' . $extension;
  $destination = rtrim($targetDir, '/') . '/' . $newFileName;

  if (move_uploaded_file($tmpName, $destination)) {
    return [
      'success' => true,
      'file_name' => $newFileName,
      'path' => $destination
    ];
  }

  return [
    'success' => false,
    'message' => 'Gagal menyimpan file.'
  ];
}
