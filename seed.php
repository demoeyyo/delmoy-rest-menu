<?php
require __DIR__ . '/config.php';
if ($pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn() > 0) {
    die('Already seeded.');
}

$pdo->prepare("INSERT IGNORE INTO menu_admins (username,password_hash) VALUES (?,?)")
    ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]); // CHANGE THIS PASSWORD AFTER LOGIN

// category => [type, [ "name|description|price", ... ]]
$menu = [
    ['Rice Dishes', 'food', ["Jollof Rice|Smoky party-style jollof|2500", "Fried Rice|Veggie fried rice with liver|2500", "Coconut Rice|Creamy coconut-infused rice|2800", "Ofada Rice & Stew|Ofada rice with ayamase sauce|3500", "White Rice & Stew|Steamed rice with tomato stew|2000"]],
    ['Swallow & Soup', 'food', ["Pounded Yam & Egusi|Melon soup with assorted meat|3500", "Amala & Ewedu|Amala with gbegiri and ewedu|3000", "Eba & Okra Soup|Fresh okra with seafood|3000", "Fufu & Ogbono|Draw soup with assorted meat|3200", "Semo & Vegetable Soup|Efo riro with fish|3000"]],
    ['Pasta & Noodles', 'food', ["Spaghetti Bolognese|Beef mince tomato sauce|3000", "Jollof Spaghetti|Naija-style jollof pasta|2200", "Indomie Special|Noodles with egg and sausage|2000", "Chicken Alfredo|Creamy pasta with grilled chicken|4000", "Stir-fry Noodles|Veggie and chicken stir-fry|3200"]],
    ['Grilled & Fried', 'food', ["Suya|Spicy grilled beef skewers|2500", "Grilled Chicken|Half chicken, peppered|4000", "Fried Chicken|Crispy golden chicken (2 pcs)|3000", "Grilled Fish|Whole tilapia, charcoal grilled|5000", "Peppered Turkey|Spicy fried turkey wings|3500"]],
    ['Local Delicacies', 'food', ["Moi Moi|Steamed bean pudding|1000", "Akara|Crispy bean fritters (5)|800", "Nkwobi|Spicy cow foot delicacy|4500", "Asun|Peppered roasted goat meat|4000", "Goat Meat Pepper Soup|Hot and spicy broth|3500"]],
    ['Special Meals', 'food', ["Chef's Special Platter|Rice, chicken, plantain, salad|6500", "Seafood Okra Combo|Okra with prawns, crab and fish|7500", "Party Pack|Jollof, fried rice, chicken, moi moi|8000", "Ofe Onugbu & Fufu|Bitterleaf soup, traditional style|3800", "Family Jollof Tray|Large tray serves 4|15000"]],

    ['Soft Drinks', 'drink', ["Coca-Cola|50cl chilled bottle|400", "Fanta Orange|50cl chilled bottle|400", "Sprite|50cl chilled bottle|400", "Pepsi|50cl chilled bottle|400", "7Up|50cl chilled bottle|400", "Mirinda|50cl chilled bottle|400", "Schweppes Tonic|Chilled tonic water|500"]],
    ['Natural Fruit Juices', 'drink', ["Fresh Orange Juice|Freshly squeezed|1500", "Pineapple Juice|Fresh, no added sugar|1500", "Watermelon Juice|Cool and refreshing|1500", "Mango Juice|Sweet ripe mango|1800", "Apple Juice|Crisp and sweet|1800", "Zobo|Hibiscus with ginger and cloves|1000", "Tiger Nut Drink|Creamy kunun aya|1200", "Carrot Juice|Fresh carrot blend|1500"]],
    ['Bottled Water', 'drink', ["Water 50cl|Table water|200", "Water 75cl|Table water|300", "Sparkling Water|Chilled sparkling|700", "Alkaline Water|pH balanced 75cl|600"]],
    ['Energy Drinks', 'drink', ["Red Bull|250ml can|1500", "Monster Energy|500ml can|1800", "Predator|Energy drink 33cl|700", "Power Horse|250ml can|1200", "Fearless|Energy drink 50cl|700"]],
    ['Milkshakes', 'drink', ["Vanilla Milkshake|Classic and creamy|2500", "Chocolate Milkshake|Rich cocoa|2500", "Strawberry Milkshake|Fresh strawberry|2500", "Banana Milkshake|Thick banana blend|2500", "Oreo Milkshake|Cookies and cream|3000", "Caramel Milkshake|Salted caramel swirl|3000", "Coffee Milkshake|Iced coffee shake|3000"]],
    ['Smoothies', 'drink', ["Strawberry-Banana Smoothie|Fruity and filling|2500", "Mango-Pineapple Smoothie|Tropical blend|2500", "Green Smoothie|Spinach, apple, cucumber|2800", "Berry Blast Smoothie|Mixed berries|3000", "Tropical Smoothie|Pineapple, coconut, mango|2800", "Avocado Smoothie|Creamy avocado|2800", "Peanut Butter Smoothie|Banana and peanut butter|3000"]],
    ['Malt Drinks', 'drink', ["Maltina|Classic malt drink|600", "Malta Guinness|Non-alcoholic malt|600", "Amstel Malta|Malt beverage|600", "Supermalt|Rich malt drink|700", "Hi-Malt|Malt drink|600"]],
    ['Special Beverages', 'drink', ["Chapman|Nigerian signature cocktail (non-alcoholic)|2000", "Kunu|Millet drink with ginger|800", "Fura da Nono|Millet and fresh milk|1200", "Ginger Shot|Fresh ginger and lemon|1000", "Iced Tea|Lemon iced tea|1200", "Hot Chocolate|Warm cocoa|1500", "Spiced Tea|Ginger and cinnamon tea|1000"]],
];

$pdo->beginTransaction();
$catIns  = $pdo->prepare("INSERT INTO menu_categories (name,type,sort_order) VALUES (?,?,?)");
$itemIns = $pdo->prepare("INSERT INTO menu_items (category_id,name,description,price) VALUES (?,?,?,?)");
$n       = 0;
foreach ($menu as $o => [$cat, $type, $rows]) {
    $catIns->execute([$cat, $type, $o]);
    $cid = $pdo->lastInsertId();
    foreach ($rows as $r) {[$name, $desc, $price] = explode('|', $r);
        $itemIns->execute([$cid, $name, $desc, $price]);
        $n++;}
}
$pdo->commit();
echo "Seeded $n items. Admin login: admin / admin123 — change it now and delete seed.php.";
