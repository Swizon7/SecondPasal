
<?php

session_start();

include "../db.php";

// Allow only admin
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    die("Access denied. Admin only.");
}

// Convert product title into a slug
function createSlug($title)
{
    if (function_exists('iconv')) {
        $title = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $title
        );
    }

    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');

    return $slug !== '' ? $slug : 'product';
}

// Get products without slugs
$result = mysqli_query(
    $conn,
    "SELECT id, title
     FROM products
     WHERE slug IS NULL OR slug = ''
     ORDER BY id ASC"
);

if (!$result) {
    die("Database error: " . mysqli_error($conn));
}

$checkStmt = mysqli_prepare(
    $conn,
    "SELECT id FROM products WHERE slug = ? LIMIT 1"
);

$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE products SET slug = ? WHERE id = ?"
);

$count = 0;

while ($product = mysqli_fetch_assoc($result)) {

    $id = (int) $product['id'];
    $baseSlug = createSlug($product['title']);

    $slug = $baseSlug;
    $number = 2;

    // Make sure the slug is unique
    while (true) {

        mysqli_stmt_bind_param(
            $checkStmt,
            "s",
            $slug
        );

        mysqli_stmt_execute($checkStmt);

        $checkResult = mysqli_stmt_get_result($checkStmt);

        if (mysqli_num_rows($checkResult) === 0) {
            break;
        }

        $slug = $baseSlug . '-' . $number;
        $number++;
    }

    // Save slug
    mysqli_stmt_bind_param(
        $updateStmt,
        "si",
        $slug,
        $id
    );

    if (mysqli_stmt_execute($updateStmt)) {
        $count++;
    }
}

mysqli_stmt_close($checkStmt);
mysqli_stmt_close($updateStmt);

echo "Successfully generated slugs for $count products.";

?>
