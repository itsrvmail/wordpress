<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $short_description = $_POST['short_description'];
    $category = $_POST['category'];

    // WooCommerce API keys
    $consumer_key = 'ck_8c0102e9d15b2d750336f433327d4ad2c810e8f4';
    $consumer_secret = 'cs_1bcec647e4730912aee8e3361f13b244938b2abc';

    // Check if the file was uploaded without errors
    if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $file_name = $_FILES["image"]["name"];
        $file_tmp = $_FILES["image"]["tmp_name"];
        $file_type = $_FILES["image"]["type"];

        // Upload the image to the WordPress media library using cURL
        $url = 'http://localhost/wordpress/wp-json/wp/v2/media';
        $headers = [
            "Authorization: Basic " . base64_encode("$consumer_key:$consumer_secret"),
            "Content-Disposition: attachment; filename=" . basename($file_name),
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'file' => new CURLFile($file_tmp, $file_type, $file_name)
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code == 201) {
            $response = json_decode($result, true);
            $image_id = $response['id'];
            $image_url = $response['source_url'];
        } else {
            die('Error uploading image: ' . $result);
        }
    } else {
        die('Error: ' . $_FILES["image"]["error"]);
    }

    // Create the product
    $product_data = [
        'name' => $name,
        'type' => 'simple',
        'regular_price' => $price,
        'description' => $description,
        'short_description' => $short_description,
        'categories' => [
            ['id' => (int)$category]
        ],
        'images' => [
            ['id' => $image_id]
        ]
    ];

    $url = 'http://localhost/wordpress/wp-json/wc/v3/products';
    $headers = [
        "Content-Type: application/json",
        "Authorization: Basic " . base64_encode("$consumer_key:$consumer_secret")
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($product_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 201) {
        $response = json_decode($result, true);
        echo 'Product created successfully. Product ID: ' . $response['id'];
    } else {
        die('Error creating product: ' . $result);
    }
}
?>
