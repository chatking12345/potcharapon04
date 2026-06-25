<?php 
session_start();
include('include/head.php');

// 1. เชื่อมต่อฐานข้อมูล
$host = "localhost"; $db = "luxe_shop"; $user = "root"; $pass = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // ดึงข้อมูลสินค้าทั้งหมด (เอาเฉพาะตัวที่พร้อมขาย)
    $stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY id DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<style>

.shop-header{
    padding:150px 0 60px;
    text-align:center;
    background:#f9f9f9;
}

.shop-container{
    padding:60px 8%;
    max-width:1400px;
    margin:0 auto;
}

/* Product Grid */

.product-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(280px,320px));
    gap:35px;
    justify-content:center;
}

/* Card */

.product-card{
    width:100%;
    max-width:320px;
    background:#fff;
    position:relative;
    overflow:hidden;
    transition:.3s ease;
    box-shadow:0 5px 20px rgba(0,0,0,.08);
}

.product-card:hover{
    transform:translateY(-6px);
}

.product-img{
    width:100%;
    height:350px;
    background-size:cover;
    background-position:center;
    position:relative;
    overflow:hidden;
}

/* Hover Button */

.product-card .add-btn{
    position:absolute;
    bottom:-55px;
    left:0;
    width:100%;
    background:#111;
    color:#fff;
    padding:15px;
    border:none;
    cursor:pointer;
    transition:.3s;
    font-weight:600;
    letter-spacing:1px;
    text-transform:uppercase;
}

.product-card:hover .add-btn{
    bottom:0;
}

.product-info{
    padding:20px;
    text-align:center;
}

.product-info h3{
    font-size:1.1rem;
    margin:10px 0;
    font-family:'Playfair Display',serif;
}

.price{
    color:#c5a059;
    font-weight:700;
    font-size:1.2rem;
}

.category{
    font-size:.75rem;
    color:#888;
    text-transform:uppercase;
    letter-spacing:1px;
}

.stock{
    font-size:.8rem;
    color:#bbb;
    margin-top:6px;
}

.out-of-stock-label{
    position:absolute;
    top:10px;
    left:10px;
    background:#ff4444;
    color:#fff;
    padding:5px 10px;
    font-size:.7rem;
    z-index:10;
    border-radius:4px;
}

/* Mobile */

@media(max-width:768px){

    .shop-container{
        padding:40px 20px;
    }

    .product-grid{
        grid-template-columns:1fr;
    }

    .product-card{
        max-width:100%;
    }

}

</style>

<body>
    <?php include('include/navbar.php'); ?>

    <header class="shop-header">
        <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem;">Our Collections</h1>
        <p style="color: #888; letter-spacing: 2px;">Sophistication in every detail.</p>
    </header>

    <main class="shop-container">
        <div class="product-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $row): ?>
                <div class="product-card">
                    <?php if ($row['stock'] <= 0): ?>
                        <div class="out-of-stock-label">Out of Stock</div>
                    <?php endif; ?>

                    <div class="product-img" style="background-image: url('<?= htmlspecialchars($row['image_url']) ?>');">
                        <?php if ($row['stock'] > 0): ?>
                            <button class="add-btn" onclick="addToCart(<?= $row['id'] ?>)">Add to Cart</button>
                        <?php endif; ?>
                    </div>

                    <div class="product-info">
                        <span class="category"><?= htmlspecialchars($row['category']) ?></span>
                        <h3><?= htmlspecialchars($row['name']) ?></h3>
                        <p class="price">$<?= number_format($row['price'], 2) ?></p>
                        <p style="font-size: 0.8rem; color: #bbb;">Stock: <?= $row['stock'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; grid-column: 1/-1;">ไม่พบสินค้าในระบบ</p>
            <?php endif; ?>
        </div>
    </main>

    <?php include('include/footer.php'); ?>

    <script>
    function addToCart(productId) {
        fetch('cart_action.php?id=' + productId)
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                const badge = document.getElementById('cart-count');
                if (badge) {
                    badge.innerText = data.totalItems;
                    badge.style.transform = 'scale(1.4)';
                    setTimeout(() => { badge.style.transform = 'scale(1)'; }, 200);
                }
            } else if (data.status === 'out_of_stock') {
                alert(data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>
    <script src="assets/main.js"></script>
</body>