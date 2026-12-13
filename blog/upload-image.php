<?php
// /Applications/XAMPP/xamppfiles/htdocs/www/html/blog/upload-image.php

header('Content-Type: application/json');

// Allowed origins (Update this for production if needed, or leave * for development)
header('Access-Control-Allow-Origin: *'); 

$imageFolder = "uploads/";

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    return;
}

reset($_FILES);
$temp = current($_FILES);

if (is_uploaded_file($temp['tmp_name'])) {
    
    // Sanitize input
    if (preg_match("/([^\w\s\d\-_~,;:\[\]\(\).])|([\.]{2,})/", $temp['name'])) {
        header("HTTP/1.1 400 Invalid file name.");
        echo json_encode(array('error' => 'Invalid file name.'));
        return;
    }

    // Verify extension
    if (!in_array(strtolower(pathinfo($temp['name'], PATHINFO_EXTENSION)), array("gif", "jpg", "png", "jpeg", "webp"))) {
        header("HTTP/1.1 400 Invalid extension.");
        echo json_encode(array('error' => 'Invalid extension.'));
        return;
    }

    // Create folder if not exists (redundant if handled by shell command, but good practice)
    if (!file_exists($imageFolder)) {
        mkdir($imageFolder, 0755, true);
    }

    // Accept upload
    $filetowrite = $imageFolder . $temp['name'];
    
    // Avoid overwriting
    if (file_exists($filetowrite)) {
        $filename = pathinfo($temp['name'], PATHINFO_FILENAME);
        $ext = pathinfo($temp['name'], PATHINFO_EXTENSION);
        $i = 1;
        while (file_exists($imageFolder . $filename . '_' . $i . '.' . $ext)) {
            $i++;
        }
        $filetowrite = $imageFolder . $filename . '_' . $i . '.' . $ext;
        $temp['name'] = $filename . '_' . $i . '.' . $ext; // Update name for response
    }

    if (move_uploaded_file($temp['tmp_name'], $filetowrite)) {
        // Return JSON response for TinyMCE
        // Important: 'location' must be the URL to the image
        // Assuming the script is in /blog/ and images are in /blog/uploads/
        // Construction of the full URL or relative path depending on how it's served.
        // Using relative path valid from the page where TinyMCE is loaded (index.php?home=...)
        // Since index.php is in root, and this file is in blog/, the relative path to image from root is blog/uploads/filename
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
        // Simple relative path logic might fail if URL rewriting is complex, using fairly robust relative path here
        $location = 'blog/' . $filetowrite; 

        echo json_encode(array('location' => $location));
    } else {
        header("HTTP/1.1 500 Server Error");
        echo json_encode(array('error' => 'Failed to move uploaded file.'));
    }
} else {
    header("HTTP/1.1 500 Server Error");
    echo json_encode(array('error' => 'No file uploaded.'));
}
?>
