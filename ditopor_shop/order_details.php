<?php
include 'database.php';

if (!isset($_GET['id'])) {
    echo "No order selected.";
    exit;
}

$id = intval($_GET['id']); // security

// ORDER INFO
$orderInfo = $conn->query("
    SELECT o.order_id, o.order_date, c.customer_name
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.customer_id
    WHERE o.order_id = $id
")->fetch_assoc();

// ITEMS
$items = $conn->query("
    SELECT oi.quantity, p.name, p.price
    FROM order_items oi
    INNER JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = $id
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Details</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="container">

<h2>Order #<?= $orderInfo['order_id'] ?></h2>
<p><strong>Customer:</strong> <?= $orderInfo['customer_name'] ?></p>
<p><strong>Date:</strong> <?= $orderInfo['order_date'] ?></p>

<h3>Items</h3>
<table>
    <tr>
        <th>Product</th>
        <th>Price</th>
        <th>Qty</th>
        <th>Subtotal</th>
    </tr>

    <?php 
    $total = 0;
    while ($i = $items->fetch_assoc()) {
        $sub = $i['quantity'] * $i['price'];
        $total += $sub;
    ?>
    <tr>
        <td><?= $i['name'] ?></td>
        <td>₱<?= number_format($i['price'], 2) ?></td>
        <td><?= $i['quantity'] ?></td>
        <td>₱<?= number_format($sub, 2) ?></td>
    </tr>
    <?php } ?>

    <tr>
        <td colspan="3"><strong>Total</strong></td>
        <td><strong>₱<?= number_format($total, 2) ?></strong></td>
    </tr>
</table>

<br>
<a class="btn" href="index.php">Back</a>

</div>
</body>
</html>
