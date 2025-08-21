<?php
require __DIR__ . '/includes/init.php';

// Page meta
$title = 'Checkout — ByteBazaar';
$page = 'checkout';
$extra_css = ['./assets/css/checkout.css'];

include __DIR__ . '/partials/header.php';

// --- Pre-flight checks ---
if (empty($_SESSION['is_logged_in'])) {
    flash('error', 'Please log in to proceed to checkout.');
    header('Location: login.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// --- AŽURIRANA LOGIKA: Izračun totala s kuponom ---
$coupon = $_SESSION['coupon'] ?? null;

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
?>

<main id="main" class="section">
    <div class="container">
        <div class="checkout-header">
            <h1>Checkout</h1>
            <a class="link-understated" href="cart.php">← Back to cart</a>
        </div>

        <div class="checkout-layout">
            <section class="checkout-form-container" aria-label="Shipping and payment information">
                <form id="checkout-form" class="auth-form" action="actions/place_order.php" method="post">
                    <?= csrf_input() ?>

                    <div class="form-section">
                        <h2>Shipping Address</h2>
                        <div class="field">
                            <label for="full_name">Full Name</label>
                            <input id="full_name" name="full_name" type="text" autocomplete="name" required />
                        </div>
                        <div class="field">
                            <label for="address">Street Address</label>
                            <input id="address" name="address" type="text" autocomplete="street-address" required />
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label for="city">City</label>
                                <input id="city" name="city" type="text" autocomplete="address-level2" required />
                            </div>
                            <div class="field">
                                <label for="zip">ZIP / Postal Code</label>
                                <input id="zip" name="zip" type="text" autocomplete="postal-code" required />
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Payment Information</h2>
                        <p class="muted">This is a demo. Please do not enter real credit card information.</p>
                        <div class="field">
                            <label for="card_number">Card Number</label>
                            <input id="card_number" name="card_number" type="text" placeholder="•••• •••• •••• ••••" required />
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label for="card_expiry">Expiry (MM/YY)</label>
                                <input id="card_expiry" name="card_expiry" type="text" placeholder="MM/YY" required />
                            </div>
                            <div class="field">
                                <label for="card_cvc">CVC</label>
                                <input id="card_cvc" name="card_cvc" type="text" placeholder="123" required />
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-lg w-full" type="submit">Pay €<?= number_format($grand_total, 2) ?></button>
                </form>
            </section>

            <aside class="order-summary" aria-label="Order summary">
                <div class="summary-card">
                    <h2>Order Summary</h2>
                    <ul class="summary-item-list">
                        <?php foreach ($cart as $item) : ?>
                            <li class="summary-item">
                                <div class="summary-item-thumb">
                                    <img src="<?= e($item['img'] ?? '') ?>" alt="<?= e($item['name']) ?>">
                                    <span class="summary-item-qty"><?= (int)($item['qty'] ?? 0) ?></span>
                                </div>
                                <div class="summary-item-meta">
                                    <p class="name"><?= e($item['name']) ?></p>
                                    <p class="price">€<?= number_format($item['price'] ?? 0, 2) ?></p>
                                </div>
                                <div class="summary-item-total">
                                    €<?= number_format(($item['price'] ?? 0) * ($item['qty'] ?? 0), 2) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <<dl class="totals-list">
    <div class="row">
        <dt>Subtotal</dt>
        <dd>€<?= number_format($subtotal, 2) ?></dd>
    </div>

    <?php if ($discount > 0): ?>
        <div class="row discount">
            <dt>Popust (<?= e($coupon['code']) ?>)</dt>
            <dd>- €<?= number_format($discount, 2) ?></dd>
        </div>
    <?php endif; ?>

    <div class="row">
        <dt>Shipping</dt>
        <dd><?= $shipping_cost > 0 ? '€' . number_format($shipping_cost, 2) : 'Free' ?></dd>
    </div>
    <div class="row total">
        <dt>Total</dt>
        <dd>€<?= number_format($grand_total, 2) ?></dd>
    </div>
</dl>
                </div>
            </aside>
        </div>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
