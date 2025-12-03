<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sweet Crumbs Bakery</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>

<body>
  <div class="container">

    <!-- Navigation -->
    <nav class="nav">
      <div class="nav-logo">
        <h1>Sweet Crumbs Bakery</h1>
      </div>
      <div class="nav-links">
        <a href="#">Home</a>
        <a href="#menu">Menu</a>
        <a href="#customers-orders">Customers & Orders</a>
        <a href="#">Contact</a>
      </div>
      <div class="nav-search">
        <input type="text" placeholder="Search products...">
        <button>Search</button>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-intro">
        <h1>Freshly Baked Goodness</h1>
        <p>Enjoy warm breads, fluffy cakes, and delicious pastries made daily.</p>
        <button onclick="window.location='#menu'">Shop Now</button>
      </div>
      <div class="hero-image">
        <img src="https://images.unsplash.com/photo-1509440159598-0de2c7bdc1d5" alt="Bakery Products">
      </div>
    </section>

    <!-- Products Section by Category -->
    <section id="menu" class="products">
      <h2 class="section-title">Our Menu</h2>

      <?php
      include 'database.php';

      $categories_sql = "SELECT * FROM categories";
      $categories_result = $conn->query($categories_sql);

      if ($categories_result->num_rows > 0) {
        while ($category = $categories_result->fetch_assoc()) {
          echo "<div class='category'>";
          echo "<h3 class='category-title'>" . $category['category_name'] . "</h3>";
          echo "<div class='category-products'>";

          $category_id = $category['category_id'];
          $products_sql = "SELECT * FROM products WHERE category_id = $category_id LIMIT 4";
          $products_result = $conn->query($products_sql);

          if ($products_result->num_rows > 0) {
            while ($product = $products_result->fetch_assoc()) {
              echo "<div class='product'>
                      <h4>" . $product['name'] . "</h4>
                      <p>₱" . number_format($product['price'], 2) . "</p>
                      <p>Stock: " . $product['quantity'] . "</p>
                      <button>Add to Cart</button>
                    </div>";
            }
          } else {
            echo "<p>No products available in this category.</p>";
          }

          echo "</div></div>";
        }
      } else {
        echo "<p>No categories found.</p>";
      }
      ?>
    </section>

    <!-- Customers & Orders Section -->
    <section id="customers-orders">
      <h2 class="section-title">Customers & Orders</h2>

      <div class="management-section">
        <!-- Add Customer Form -->
        <div class="card customer-card">
          <h3>Add New Customer</h3>
          <?php
          if (isset($_POST['add_customer'])) {
            $name = $_POST['name'];
            $phone = $_POST['phone'];
            $address = $_POST['address'];

            $sql = "INSERT INTO customers (customer_name, phone, address) VALUES ('$name','$phone','$address')";
            if ($conn->query($sql)) echo "<p class='success-msg'>Customer added successfully!</p>";
            else echo "<p class='error-msg'>Error: " . $conn->error . "</p>";
          }
          ?>
          <form method="POST" class="form-card">
            <input type="text" name="name" placeholder="Customer Name" required>
            <input type="text" name="phone" placeholder="Phone">
            <input type="text" name="address" placeholder="Address">
            <button type="submit" name="add_customer">Add Customer</button>
          </form>
        </div>

        <!-- Create Order Form -->
        <div class="card order-card">
          <h3>Create New Order</h3>
          <?php
          $customers = $conn->query("SELECT * FROM customers");
          $products = $conn->query("SELECT * FROM products");

          if (isset($_POST['create_order'])) {
            $customer_id = $_POST['customer_id'];
            $product_ids = $_POST['product_id'] ?? [];
            $quantities = $_POST['quantity'] ?? [];

            if (!empty($product_ids)) {
              $total = 0;
              for ($i = 0; $i < count($product_ids); $i++) {
                $p = $conn->query("SELECT price FROM products WHERE product_id=" . $product_ids[$i])->fetch_assoc();
                $total += $p['price'] * $quantities[$i];
              }

              $conn->query("INSERT INTO orders (customer_id,total_amount) VALUES ($customer_id,$total)");
              $order_id = $conn->insert_id;

              for ($i = 0; $i < count($product_ids); $i++) {
                $p = $conn->query("SELECT price FROM products WHERE product_id=" . $product_ids[$i])->fetch_assoc();
                $price = $p['price'];
                $conn->query("INSERT INTO order_items (order_id,product_id,quantity,price) VALUES ($order_id," . $product_ids[$i] . "," . $quantities[$i] . ",$price)");
              }
              echo "<p class='success-msg'>Order created successfully!</p>";
            } else {
              echo "<p class='error-msg'>Select at least one product.</p>";
            }
          }
          ?>
          <form method="POST" class="form-card">
            <label>Select Customer:</label>
            <select name="customer_id" required>
              <option value="">--Select Customer--</option>
              <?php while ($c = $customers->fetch_assoc()) : ?>
                <option value="<?= $c['customer_id'] ?>"><?= $c['customer_name'] ?></option>
              <?php endwhile; ?>
            </select>

            <label>Select Products:</label>
            <div class="products-checkboxes">
              <?php while ($p = $products->fetch_assoc()) : ?>
                <div class="product-item">
                  <input type="checkbox" name="product_id[]" value="<?= $p['product_id'] ?>">
                  <?= $p['name'] ?> (₱<?= number_format($p['price'], 2) ?>)
                  Qty: <input type="number" name="quantity[]" value="1" min="1">
                </div>
              <?php endwhile; ?>
            </div>
            <button type="submit" name="create_order">Create Order</button>
          </form>
        </div>
      </div>

      <!-- View Orders Table -->
      <div class="card orders-card">
        <h3>All Orders</h3>
        <?php
        $orders_sql = "SELECT o.order_id, c.customer_name, COUNT(oi.order_item_id) AS total_items 
                       FROM orders o
                       JOIN customers c ON o.customer_id=c.customer_id
                       JOIN order_items oi ON o.order_id=oi.order_id
                       GROUP BY o.order_id";
        $orders = $conn->query($orders_sql);
        ?>
        <table class="orders-table">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Total Items</th>
            </tr>
          </thead>
          <tbody>
            <?php
// Fetch orders with total items and total amount
$orders_sql = "
    SELECT 
        o.order_id, 
        c.customer_name, 
        COUNT(oi.order_item_id) AS total_items,
        SUM(oi.quantity * oi.price) AS total_amount
    FROM orders o
    JOIN customers c ON o.customer_id = c.customer_id
    JOIN order_items oi ON o.order_id = oi.order_id
    GROUP BY o.order_id
";
$orders = $conn->query($orders_sql);
?>

<table class="orders-table">
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Total Items</th>
            <th>Total Amount</th>
            <th>View Details</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($o = $orders->fetch_assoc()) : ?>
        <tr>
            <td><?= $o['order_id'] ?></td>
            <td><?= $o['customer_name'] ?></td>
            <td><?= $o['total_items'] ?></td>
            <td>₱<?= number_format($o['total_amount'], 2) ?></td>
            <td><a class="btn" href="order_details.php?id=<?= $o['order_id'] ?>">View</a></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

          </tbody>
        </table>
      </div>
    </section>

  </div>
</body>
</html>
