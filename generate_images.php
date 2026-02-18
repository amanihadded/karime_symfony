<?php
/**
 * Script to generate placeholder images for categories and products
 * and update the database accordingly.
 */

$pdo = new PDO('mysql:host=127.0.0.1;dbname=karime_parapharmacie;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$categoriesDir = __DIR__ . '/public/uploads/categories';
$productsDir = __DIR__ . '/public/uploads/products';

// Ensure directories exist
if (!is_dir($categoriesDir)) mkdir($categoriesDir, 0777, true);
if (!is_dir($productsDir)) mkdir($productsDir, 0777, true);

/**
 * Generate a placeholder image with text, icon suggestion, and gradient background
 */
function generatePlaceholder(string $text, string $outputPath, array $color1, array $color2, int $width = 400, int $height = 300): void
{
    $img = imagecreatetruecolor($width, $height);
    
    // Create gradient background
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int)($color1[0] + ($color2[0] - $color1[0]) * $ratio);
        $g = (int)($color1[1] + ($color2[1] - $color1[1]) * $ratio);
        $b = (int)($color1[2] + ($color2[2] - $color1[2]) * $ratio);
        $lineColor = imagecolorallocate($img, $r, $g, $b);
        imageline($img, 0, $y, $width - 1, $y, $lineColor);
    }
    
    // Add decorative circles
    $circleColor = imagecolorallocatealpha($img, 255, 255, 255, 100);
    imagefilledellipse($img, (int)($width * 0.8), (int)($height * 0.2), 120, 120, $circleColor);
    imagefilledellipse($img, (int)($width * 0.15), (int)($height * 0.75), 80, 80, $circleColor);
    
    // Add a leaf/nature symbol (simple geometric)
    $leafColor = imagecolorallocatealpha($img, 255, 255, 255, 80);
    $cx = (int)($width / 2);
    $cy = (int)($height / 2) - 20;
    imagefilledellipse($img, $cx - 15, $cy, 40, 60, $leafColor);
    imagefilledellipse($img, $cx + 15, $cy, 40, 60, $leafColor);
    
    // Add text
    $white = imagecolorallocate($img, 255, 255, 255);
    $shadow = imagecolorallocatealpha($img, 0, 0, 0, 80);
    
    // Use built-in font (5 is the largest built-in font)
    $font = 5;
    $textWidth = imagefontwidth($font) * strlen($text);
    $textX = (int)(($width - $textWidth) / 2);
    $textY = (int)($height / 2) + 20;
    
    // Shadow
    imagestring($img, $font, $textX + 1, $textY + 1, $text, $shadow);
    // Text
    imagestring($img, $font, $textX, $textY, $text, $white);
    
    // Add "Bio" / "Naturel" small label
    $labelFont = 3;
    $label = "Parapharmacie Bio";
    $labelWidth = imagefontwidth($labelFont) * strlen($label);
    $labelX = (int)(($width - $labelWidth) / 2);
    imagestring($img, $labelFont, $labelX, $height - 30, $label, $white);
    
    // Add border
    $borderColor = imagecolorallocatealpha($img, 255, 255, 255, 90);
    imagerectangle($img, 5, 5, $width - 6, $height - 6, $borderColor);
    
    imagejpeg($img, $outputPath, 90);
    imagedestroy($img);
}

// Color palettes for categories (gradient pairs)
$categoryColors = [
    [[76, 175, 80], [27, 94, 32]],    // Green
    [[33, 150, 243], [13, 71, 161]],   // Blue
    [[156, 39, 176], [74, 20, 140]],   // Purple
    [[255, 152, 0], [230, 81, 0]],     // Orange
    [[233, 30, 99], [136, 14, 79]],    // Pink
];

// Color palettes for products
$productColors = [
    [[0, 150, 136], [0, 77, 64]],      // Teal
    [[63, 81, 181], [26, 35, 126]],     // Indigo
    [[139, 195, 74], [51, 105, 30]],    // Light Green
    [[255, 87, 34], [191, 54, 12]],     // Deep Orange
    [[121, 85, 72], [62, 39, 35]],      // Brown
    [[0, 188, 212], [0, 96, 100]],      // Cyan
    [[205, 220, 57], [130, 119, 23]],   // Lime
    [[103, 58, 183], [49, 27, 146]],    // Deep Purple
    [[255, 193, 7], [255, 111, 0]],     // Amber
    [[96, 125, 139], [38, 50, 56]],     // Blue Grey
    [[244, 67, 54], [183, 28, 28]],     // Red
    [[0, 230, 118], [0, 105, 92]],      // Green accent
    [[41, 182, 246], [1, 87, 155]],     // Light Blue
    [[255, 167, 38], [230, 81, 0]],     // Orange accent
    [[171, 71, 188], [106, 27, 154]],   // Purple accent
    [[129, 199, 132], [27, 94, 32]],    // Light Green accent
];

echo "=== Generating Category Images ===\n";
$categories = $pdo->query("SELECT id, name FROM category ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$updateCat = $pdo->prepare("UPDATE category SET image = :image WHERE id = :id");

foreach ($categories as $i => $cat) {
    $colorIdx = $i % count($categoryColors);
    $filename = 'category-' . $cat['id'] . '-' . uniqid() . '.jpg';
    $path = $categoriesDir . '/' . $filename;
    
    generatePlaceholder($cat['name'], $path, $categoryColors[$colorIdx][0], $categoryColors[$colorIdx][1]);
    $updateCat->execute(['image' => $filename, 'id' => $cat['id']]);
    
    echo "  [OK] Category #{$cat['id']} '{$cat['name']}' -> {$filename}\n";
}

echo "\n=== Generating Product Images ===\n";
$products = $pdo->query("SELECT id, name FROM product ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$updateProd = $pdo->prepare("UPDATE product SET image = :image WHERE id = :id");

foreach ($products as $i => $prod) {
    $colorIdx = $i % count($productColors);
    $filename = 'product-' . $prod['id'] . '-' . uniqid() . '.jpg';
    $path = $productsDir . '/' . $filename;
    
    // Truncate long product names for the image
    $displayName = mb_strlen($prod['name']) > 35 ? mb_substr($prod['name'], 0, 32) . '...' : $prod['name'];
    generatePlaceholder($displayName, $path, $productColors[$colorIdx][0], $productColors[$colorIdx][1]);
    $updateProd->execute(['image' => $filename, 'id' => $prod['id']]);
    
    echo "  [OK] Product #{$prod['id']} '{$prod['name']}' -> {$filename}\n";
}

echo "\n=== Verification ===\n";
$catCount = count(glob($categoriesDir . '/*.jpg'));
$prodCount = count(glob($productsDir . '/*.jpg'));
echo "Category images in folder: {$catCount}\n";
echo "Product images in folder: {$prodCount}\n";

$nullCats = $pdo->query("SELECT COUNT(*) FROM category WHERE image IS NULL")->fetchColumn();
$nullProds = $pdo->query("SELECT COUNT(*) FROM product WHERE image IS NULL")->fetchColumn();
echo "Categories with NULL image: {$nullCats}\n";
echo "Products with NULL image: {$nullProds}\n";

echo "\nDone! All images generated and database updated.\n";
