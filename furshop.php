<?php
include("DBconnect.php");
session_start();

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['buy'])) {
    $product_id = intval($_GET['buy']);
    $stmt = $conn->prepare("SELECT * FROM product WHERE product_id=? AND quantity>0");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] == $row['product_id']) {
                $item['quantity']++;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id'   => $row['product_id'],
                'product_name' => $row['product_name'],
                'price'        => $row['price'],
                'quantity'     => 1
            ];
        }
    }
    $stmt->close();
    header("Location: furshop.php"); 
    exit();
}

if (isset($_GET['remove'])) {
    $remove_index = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$remove_index])) {
        unset($_SESSION['cart'][$remove_index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); 
    }
    header("Location: furshop.php");
    exit();
}

if (isset($_POST['pay_now'])) {
    foreach ($_SESSION['cart'] as $item) {
        $stmt = $conn->prepare("UPDATE product SET quantity = quantity - ? WHERE product_id = ? AND quantity >= ?");
        $stmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['quantity']);
        $stmt->execute();
        $stmt->close();
    }
    $_SESSION['cart'] = []; 
    $payment_message = "✅ Payment Successful! Your items have been purchased.";
}

$where = "1";
$params = [];
$types = "";

if (isset($_GET['min_price']) && $_GET['min_price'] !== "") {
    $where .= " AND price >= ?";
    $params[] = $_GET['min_price'];
    $types .= "d";
}
if (isset($_GET['max_price']) && $_GET['max_price'] !== "") {
    $where .= " AND price <= ?";
    $params[] = $_GET['max_price'];
    $types .= "d";
}
if (isset($_GET['keyword']) && $_GET['keyword'] !== "") {
    $where .= " AND description LIKE ?";
    $params[] = "%" . $_GET['keyword'] . "%";
    $types .= "s";
}

// 🔹 CHANGE: Category filter using description keywords
if (isset($_GET['category']) && $_GET['category'] !== "") {
    $where .= " AND description LIKE ?";
    $params[] = "%" . $_GET['category'] . "%";
    $types .= "s";
}

$sql = "SELECT * FROM product WHERE $where ORDER BY product_id DESC";
$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>🐾 FurShop - Tailtales</title>
<style>
body{font-family:sans-serif;background:#fffaf0;margin:0;}
header{background:linear-gradient(90deg,#84fab0,#8fd3f4);padding:20px;text-align:center;font-size:26px;font-weight:bold;}
header a{text-decoration:none;color:#fff;}
.topbar{display:flex;justify-content:space-between;align-items:center;background:#fff;padding:10px 20px;border-bottom:1px solid #ddd;}
.filter-box{margin:20px;text-align:center;}
.filter-box input,.filter-box select{padding:6px;margin:4px;border-radius:5px;border:1px solid #ccc;}
.filter-box button{padding:6px 12px;background:#20b2aa;color:white;border:none;border-radius:5px;cursor:pointer;}
.filter-box button:hover{background:#1a8f85;}
.products-container{display:flex;flex-wrap:wrap;justify-content:center;gap:20px;padding:20px;}
.product-card{background:white;width:250px;border-radius:12px;box-shadow:0 4px 8px rgba(0,0,0,0.1);overflow:hidden;padding:15px;text-align:center;}
.product-card h3{color:#20b2aa;}
.product-card p{font-size:14px;color:#555;}
.product-card a{display:inline-block;margin-top:10px;padding:6px 12px;background:#ff6f61;color:white;text-decoration:none;border-radius:6px;}
.product-card a:hover{background:#e55b50;}
.cart-container{max-width:700px;margin:30px auto;background:white;padding:20px;border-radius:12px;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
.cart-item{display:flex;justify-content:space-between;padding:10px;border-bottom:1px solid #eee;}
.cart-item:last-child{border-bottom:none;}
.cart-item span{flex:1;}
.remove{color:red;text-decoration:none;font-weight:bold;}
.total{text-align:right;font-size:18px;margin-top:20px;font-weight:bold;}
.payment-message{text-align:center;color:green;font-weight:bold;margin:10px;}
footer{text-align:center;margin-top:30px;padding:15px;background:#fbeaff;}
</style>
</head>
<body>

<header><a href="index.php">🐾 Tailtales - FurShop</a></header>
<div class="topbar">
  <div>🛍️ Welcome to FurShop</div>
  <div><a href="#cart">🛒 Basket (<?php echo count($_SESSION['cart']); ?>)</a></div>
</div>

<?php if(isset($payment_message)) echo "<div class='payment-message'>{$payment_message}</div>"; ?>

<!-- Filter -->
<div class="filter-box">
  <form method="get" action="furshop.php">
    <input type="number" step="0.01" name="min_price" placeholder="Min Price" value="<?php echo $_GET['min_price'] ?? ''; ?>">
    <input type="number" step="0.01" name="max_price" placeholder="Max Price" value="<?php echo $_GET['max_price'] ?? ''; ?>">
    <input type="text" name="keyword" placeholder="Search by description" value="<?php echo $_GET['keyword'] ?? ''; ?>">

    <!-- 🔹 CHANGE: Category dropdown using description keywords -->
    <select name="category">
        <option value="">All Categories</option>
        <option value="Food" <?php if(($_GET['category'] ?? '')=="Food") echo "selected"; ?>>Food</option>
        <option value="Accessories" <?php if(($_GET['category'] ?? '')=="Accessories") echo "selected"; ?>>Accessories</option>
        <option value="Toys" <?php if(($_GET['category'] ?? '')=="Toys") echo "selected"; ?>>Toys</option>
        <option value="Healthcare" <?php if(($_GET['category'] ?? '')=="Healthcare") echo "selected"; ?>>Healthcare</option>
        <option value="Housing" <?php if(($_GET['category'] ?? '')=="Housing") echo "selected"; ?>>Housing</option>
    </select>

    <button type="submit">Filter</button>
  </form>
</div>

<!-- Products -->
<div class="products-container">
<?php if ($products && $products->num_rows > 0): ?>
  <?php while($p = $products->fetch_assoc()): ?>
    <div class="product-card">
      <h3><?php echo htmlspecialchars($p['product_name']); ?></h3>
      <p><?php echo htmlspecialchars($p['description']); ?></p>
      <p>💲 <?php echo number_format($p['price'], 2); ?></p>
      <p>Available: <?php echo $p['quantity']; ?></p>
      <?php if($p['quantity']>0): ?>
        <a href="furshop.php?buy=<?php echo $p['product_id']; ?>">Buy</a>
      <?php else: ?>
        <span style="color:red;font-weight:bold;">Out of Stock</span>
      <?php endif; ?>
    </div>
  <?php endwhile; ?>
<?php else: ?>
  <p>No products found.</p>
<?php endif; ?>
</div>

<!-- Cart Section -->
<a name="cart"></a>
<div class="cart-container">
    <h2>Your Basket</h2>
    <?php if (count($_SESSION['cart']) > 0): ?>
        <?php $total = 0; ?>
        <form method="post" action="">
        <?php foreach($_SESSION['cart'] as $index => $item): ?>
            <div class="cart-item">
                <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                <span>Qty: <?php echo $item['quantity']; ?></span>
                <span>💲<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                <a class="remove" href="furshop.php?remove=<?php echo $index; ?>">❌ Remove</a>
            </div>
            <?php $total += $item['price'] * $item['quantity']; ?>
        <?php endforeach; ?>
        <div class="total">Total: 💲<?php echo number_format($total, 2); ?></div>
        <div style="text-align:center;margin-top:15px;">
            <button type="submit" name="pay_now" style="padding:10px 20px;background:#ff6f61;color:white;border:none;border-radius:5px;cursor:pointer;">Pay Now</button>
        </div>
        </form>
    <?php else: ?>
        <p>Your basket is empty 🛒</p>
    <?php endif; ?>
</div>

<footer>© 2025 Tailtales. All rights reserved.</footer>
</body>
</html>
