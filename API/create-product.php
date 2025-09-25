<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Product</title>
</head>
<body>
    <form action="create_product_action.php" method="post" enctype="multipart/form-data">
        <label for="name">Product Name:</label><br>
        <input type="text" id="name" name="name" required><br><br>
        <label for="price">Regular Price:</label><br>
        <input type="text" id="price" name="price" required><br><br>
        <label for="description">Description:</label><br>
        <textarea id="description" name="description" required></textarea><br><br>
        <label for="short_description">Short Description:</label><br>
        <textarea id="short_description" name="short_description" required></textarea><br><br>
        <label for="category">Category ID:</label><br>
        <input type="text" id="category" name="category" required><br><br>
        <label for="image">Upload Image:</label><br>
        <input type="file" id="image" name="image" required><br><br>
        <input type="submit" value="Create Product">
    </form>
</body>
</html>
