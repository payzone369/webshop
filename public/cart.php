<?php
// Page meta - this is where we link our new dynamic cart script
$title = 'Your Cart — ByteBazaar';
$page = 'cart';
$extra_css = ['/project/public/assets/css/cart.css'];
$extra_js = ['/project/public/assets/js/cart.js']; // IMPORTANT: Load our new interactive cart script

include __DIR__ . '/partials/header.php';

// --- Cart Logic: Calculate initial state from the PHP session ---
$cart = $_SESSION['cart'] ?? [];
$coupon = $_SESSION['coupon'] ?? null; // Dohvati kupon ako postoji u sesiji

$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += ($item['price'] ?? 0) * ($item['qty'] ?? 0);
}

$discount = 0;
if ($coupon) {
    if ($coupon['discount_type'] === 'percentage') {
        $discount = $subtotal * ($coupon['value'] / 100);
    } else {
        $discount = $coupon['value'];
    }
    $discount = min($discount, $subtotal);
}


$shipping_cost = ($subtotal > 0 && $subtotal < 50) ? 4.99 : 0.00;
$grand_total = $subtotal - $discount + $shipping_cost;
$total_items = array_sum(array_column($cart, 'qty'));
?>

<section class="section shop-header">
    <div class="container">
        <div class="shop-toolbar">
            <div class="toolbar-left">
                <h1>Your Cart</h1>
                <div class="result-count" aria-live="polite">
                    <span id="item-count"><?= (int)$total_items ?></span> items
                </div>
            </div>
            <div class="toolbar-right">
                <a class="link-understated" href="games.php">Continue shopping →</a>
            </div>
        </div>
    </div>
</section>

<main id="main" class="section">
    <div class="container">
        <!-- The cart-layout container is the main trigger for cart.js -->
        <div class="cart-layout">
            <?php if (empty($cart)) : ?>
                <div class="cart-empty" style="grid-column: 1 / -1;">
                    <div class="empty-icon">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h.94c.45 0 .84.3.96.73l.3 1.12M8 9h9.4a1 1 0 0 1 .98 1.2l-1 5a1 1 0 0 1-.98.8H9.6a1 1 0 0 1-.98-.8L7.4 8M6 6H4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path><circle cx="10" cy="20" r="1.5" fill="currentColor"></circle><circle cx="17" cy="20" r="1.5" fill="currentColor"></circle></svg>
                    </div>
                    <h2>Your cart is empty</h2>
                    <p class="muted">Looks like you haven't added anything to your cart yet.</p>
                    <a href="index.php" class="btn">Start Shopping</a>
                </div>
            <?php else : ?>
                <section class="cart-items-container" aria-label="Shopping cart items">
                    <!-- No <form> tag is needed anymore. JS handles everything. -->
                    <ul class="cart-list">
                        <?php foreach ($cart as $id => $item) : ?>
                            <li class="cart-item" data-product-id="<?= (int)$id ?>" data-price="<?= e($item['price']) ?>">
                                <a class="cart-item-thumb" href="#">
                                    <img alt="<?= e($item['name']) ?>" src="<?= e($item['img'] ?? '') ?>" loading="lazy">
                                </a>
                                <div class="cart-item-meta">
                                    <h3 class="title"><a href="#"><?= e($item['name']) ?></a></h3>
                                    <div class="price">€<?= number_format($item['price'], 2) ?></div>
                                    <!-- This is now a <button> for better accessibility, controlled by JS -->
                                    <button type="button" class="remove-link" data-action="remove">Remove</button>
                                </div>
                                <div class="cart-item-qty">
                                    <label for="q_<?= (int)$id ?>" class="sr-only">Quantity for <?= e($item['name']) ?></label>
                                    <input id="q_<?= (int)$id ?>" class="qty-input" type="number" min="0" max="99" value="<?= (int)$item['qty'] ?>">
                                </div>
                                <div class="cart-item-total line-total">
                                    €<?= number_format($item['price'] * $item['qty'], 2) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="cart-actions">
                        <!-- This button is now controlled by JS via its data-action attribute -->
                        <button type="button" class="btn btn-ghost" data-action="clear">Clear Cart</button>
                    </div>
                </section>

                <aside class="order-summary" aria-label="Order summary">
                    <div class="summary-card">
                        <form id="coupon-form" class="coupon-form">
                            <label for="coupon_code" class="sr-only">Kupon kod</label>
                            <div class="field-row">
                                <input type="text" name="coupon_code" id="coupon_code" placeholder="Unesite kupon kod" value="<?= e($coupon['code'] ?? '') ?>">
                                <button type="submit" class="btn btn-sm">Primijeni</button>
                            </div>
                            <div class="coupon-message"></div>
                        </form>
                        <hr>
                        <h2>Summary</h2>
                        <dl class="totals-list">
    <div class="row"><dt>Subtotal</dt><dd id="subtotal">€<?= number_format($subtotal, 2) ?></dd></div>

    <div class="row discount" id="discount-row" style="<?= $discount > 0 ? '' : 'display: none;' ?>">
        <dt>Popust (<?= e($coupon['code'] ?? '') ?>)</dt>
        <dd id="discount-amount">- €<?= number_format($discount, 2) ?></dd>
    </div>
    <div class="row"><dt>Shipping</dt><dd id="shipping"><?= $shipping_cost > 0 ? '€' . number_format($shipping_cost, 2) : 'Free' ?></dd></div>
    <div class="row total"><dt>Total</dt><dd id="total">€<?= number_format($grand_total, 2) ?></dd></div>
</dl>
                        <div class="summary-actions">
                            <a id="checkout-btn" class="btn btn-lg w-full <?= $total_items === 0 ? 'disabled' : '' ?>" href="<?= $total_items > 0 ? 'checkout.php' : '#' ?>">Proceed to Checkout</a>
                        </div>
                        <div class="secure-badges">
                            <p class="muted">✓ SSL Secure Checkout</p>
                            <p class="muted">✓ 30-Day Return Policy</p>
                        </div>
                    </div>
                </aside>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>