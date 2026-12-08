<?php
    require __DIR__ . '/config.php';
    $S   = getSettings($pdo);
    $cur = $S['currency'];

    $cats    = $pdo->query("SELECT * FROM menu_categories ORDER BY type, sort_order, id")->fetchAll();
    $items   = $pdo->query("SELECT * FROM menu_items WHERE is_active=1 ORDER BY id")->fetchAll();
    $byCat   = [];
    $jsItems = [];
    $typeOf  = array_column($cats, 'type', 'id');
    foreach ($items as $it) {
    $byCat[$it['category_id']][] = $it;
    $jsItems[$it['id']]          = [
        'id'    => (int) $it['id'],
        'name'  => $it['name'],
        'price' => (float) $it['price'],
        'type'  => $typeOf[$it['category_id']] ?? 'food',
        'image' => item_image($it['image']),
    ];
    }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($S['restaurant_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/menu.css">
</head>

<body>
    <header class="hero">
        <div class="hero-inner">
            <span class="eyebrow">A FINE DINING EXPERIENCE</span>
            <div class="logo-mark" aria-hidden="true">✦</div>
            <h1><?php echo e($S['restaurant_name']) ?></h1>
            <p><?php echo e($S['welcome_message']) ?></p>
            <a class="hero-cta" href="#foods">Explore the menu <span aria-hidden="true">↓</span></a>
        </div>
    </header>

    <nav class="menu-nav" aria-label="Menu navigation">
        <div class="nav-inner">
            <div class="nav-links">
                <a href="#foods">Food Menu</a>
                <a href="#drinks">Drinks Menu</a>
            </div>
            <button class="cartbtn" type="button" onclick="openCart()">
                <span aria-hidden="true">♧</span> Your Basket <span class="cart-count" id="cc">0</span>
            </button>
        </div>
    </nav>

    <?php foreach (['food' => ['foods', 'Our Food Menu'], 'drink' => ['drinks', 'Our Drinks Menu']] as $type => [$anchor, $title]): ?>
        <section id="<?php echo $anchor ?>">
            <div class="section-heading"><span class="eyebrow">MADE WITH CARE</span><h1><?php echo $title ?></h1><p>Thoughtfully prepared. Beautifully served.</p></div>
            <?php foreach ($cats as $c):
                    if ($c['type'] !== $type || empty($byCat[$c['id']])) {
                        continue;
                    }
            ?>
                <h2 class="cat"><?php echo e($c['name']) ?></h2>
                <div class="grid">
                    <?php foreach ($byCat[$c['id']] as $it): ?>
                        <article class="card">
                            <img loading="lazy" src="<?php echo e(item_image($it['image'])) ?>" alt="<?php echo e($it['name']) ?>">
                            <div class="b">
                                <h3><?php echo e($it['name']) ?></h3>
                                <p><?php echo e($it['description']) ?></p>
                                <div class="price"><?php echo e($cur) . number_format($it['price'], 2) ?></div>
                                <button class="add" onclick="addToCart(<?php echo (int) $it['id'] ?>)">Add to Cart</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>

    <div id="overlay" onclick="if(event.target===this)closeCart()">
        <div class="panel" role="dialog" aria-modal="true" aria-labelledby="orderTitle">
            <!-- STEP 1: CART + CUSTOMER INFO -->
            <div id="stepCart">
                <div class="panel-heading">
                    <div><span class="eyebrow">YOUR SELECTION</span><h2 id="orderTitle">Your Order</h2></div>
                    <button class="close-cart" type="button" onclick="closeCart()" aria-label="Close cart">×</button>
                </div>
                <div id="cartList"></div>
                <div class="tot">
                    <div><span>Total Food</span><span id="tFood"></span></div>
                    <div><span>Total Drinks</span><span id="tDrink"></span></div>
                    <div><span>Takeaway Charge</span><span id="tFee"></span></div>
                    <div class="g"><span>Grand Total</span><span id="tGrand"></span></div>
                </div>

                <label>Order Type</label>
                <div class="opt">
                    <label><input type="radio" name="otype" value="eat_in" checked onchange="render()"> <span>🍽️ Eat
                            In</span></label>
                    <label><input type="radio" name="otype" value="takeaway" onchange="render()"> <span>🥡
                            Takeaway</span></label>
                </div>
                <label>Full Name</label><input type="text" id="cname">
                <label>WhatsApp Number</label><input type="tel" id="cwa" placeholder="08012345678 or +2348012345678">
                <label>Special Requests (optional)</label><textarea id="cnotes" rows="2"></textarea>
                <div class="err" id="formErr"></div>
                <button class="btn" id="checkoutBtn" onclick="checkout()">CHECKOUT</button>
            </div>

            <!-- STEP 2: PAYMENT -->
            <div id="stepPay" class="hide">
                <div class="panel-heading"><div><span class="eyebrow">SECURE CHECKOUT</span><h2>Payment</h2></div></div>
                <div id="timer">02:00</div>
                <div id="payBody">
                    <div class="bank">
                        <div><span>Bank</span><b><?php echo e($S['bank_name']) ?></b></div>
                        <div><span>Account Name</span><b><?php echo e($S['account_name']) ?></b></div>
                        <div><span>Account Number</span><b><?php echo e($S['account_number']) ?></b></div>
                        <div><span>Amount Payable</span><b id="payAmt"></b></div>
                        <div><span>Order Reference</span><b id="payRef"></b></div>
                    </div>
                    <p style="font-size:.85rem">Transfer the exact amount, then upload your proof of payment before the
                        timer ends.</p>
                    <label>Upload Proof of Payment (image)</label>
                    <input type="file" id="proof" accept="image/*">
                    <div class="err" id="proofErr"></div>
                    <button class="btn" id="uploadBtn" onclick="uploadProof()">I Have Paid – Submit Proof</button>
                </div>
                <div id="expiredBox" class="expired hide">
                    ⏰ Payment session expired. Your order has NOT been marked as paid.
                    <button class="btn" onclick="restartCheckout()">Try Again</button>
                </div>
                <div id="doneBox" class="ok hide">
                    ✅ Proof received! Your payment is awaiting confirmation by the restaurant.
                    <a class="wa" id="waLink" target="_blank" rel="noopener">Send Order to Restaurant on WhatsApp</a>
                    <button class="btn" onclick="finishOrder()" style="background:#555">Done</button>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="menu-config"><?php
        echo json_encode([
            'items' => $jsItems,
            'currency' => $cur,
            'takeawayFee' => (float) $S['takeaway_fee']
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    ?></script>
    <script src="assets/js/menu.js" defer></script>
</body>

</html>