<?php
// includes/image_upload.php
// Checks an uploaded recipe photo and saves it into the uploads/ folder.
//
// save_uploaded_image($_FILES['image']) returns an array:
//   ['name' => 'a1b2....jpg', 'error' => null]  -> saved; store 'name' in the database
//   ['name' => null,          'error' => null]  -> the user did not choose a photo
//   ['name' => null,          'error' => '...'] -> rejected; show the message

if (!function_exists('save_uploaded_image')) {
    function save_uploaded_image(array $file): array
    {
        $max_size = 1048576; // 1 MB in bytes

        // The only image types we accept, and the extension WE give to each one
        $allowed_types = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        // 1) Did the upload itself work?
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['name' => null, 'error' => 'The photo upload was invalid.'];
        }
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['name' => null, 'error' => null];
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return ['name' => null, 'error' => 'The photo is too large (maximum 1 MB).'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['name' => null, 'error' => 'The photo could not be uploaded. Please try again.'];
        }

        // 2) Size limit
        if ($file['size'] > $max_size) {
            return ['name' => null, 'error' => 'The photo is too large (maximum 1 MB).'];
        }

        // 3) Was this file really uploaded through our form?
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['name' => null, 'error' => 'The photo upload was invalid.'];
        }

        // 4) Find the REAL type by looking inside the file.
        //    We never trust the file name or the type sent by the browser.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->file($file['tmp_name']);
        if (!isset($allowed_types[$mime_type])) {
            return ['name' => null, 'error' => 'Only JPG, PNG and WebP photos are allowed.'];
        }

        // 5) Second check: PHP must be able to read it as an image
        if (@getimagesize($file['tmp_name']) === false) {
            return ['name' => null, 'error' => 'The file is not a valid image.'];
        }

        // 6) Safe random file name. The original name is thrown away.
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed_types[$mime_type];
        $target = __DIR__ . '/../uploads/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return ['name' => null, 'error' => 'The photo could not be saved. Please try again.'];
        }

        return ['name' => $filename, 'error' => null];
    }
}



if (!function_exists('delete_uploaded_image')) {
    // Deletes a photo from uploads/. Only file names that look EXACTLY like the
    // names we generate (32 hex characters + extension) are accepted.
    function delete_uploaded_image(?string $filename): void
    {
        if ($filename === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            return;
        }
        $path = __DIR__ . '/../uploads/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}