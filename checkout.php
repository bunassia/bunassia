<?php
/**
 * Bunassia - Checkout Page
 * Shipping address, order summary, and payment.
 * Cart data is passed via localStorage (JavaScript).
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Bunassia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#0d542b', light: '#1b7e44' },
                        accent: '#59168b',
                        warm: '#faf9f7',
                        cream: '#f5f0e8'
                    },
                    fontFamily: {
                        serif: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #fafafa; }
        .font-serif { font-family: 'Playfair Display', serif; }

        .checkout-layout {
            max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem;
            display: grid; grid-template-columns: 1fr 380px; gap: 3rem; align-items: start;
        }
        @media (max-width: 768px) {
            .checkout-layout { grid-template-columns: 1fr; }
        }

        .form-section { background: #fff; border-radius: 16px; padding: 1.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
        .form-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;
            padding-bottom: 0.75rem; border-bottom: 1px solid #f1f1f1;
        }
        .form-label { display: block; font-size: 0.8rem; font-weight: 600; color: #333; margin-bottom: 0.3rem; }
        .form-input {
            width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid #e2e2e2;
            border-radius: 10px; font-size: 0.9rem; transition: border-color 0.2s; outline: none;
            background: #fff;
        }
        .form-input:focus { border-color: #0d542b; box-shadow: 0 0 0 3px rgba(13,84,43,0.08); }
        .form-input.error { border-color: #e74c3c; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }

        .order-summary-card {
            background: #fff; border-radius: 16px; padding: 1.75rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06); position: sticky; top: 2rem;
        }
        .order-summary-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;
            padding-bottom: 0.75rem; border-bottom: 1px solid #f1f1f1;
        }

        .order-item {
            display: flex; gap: 0.75rem; padding: 0.75rem 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .order-item:last-child { border-bottom: none; }
        .order-item-img {
            width: 56px; height: 56px; border-radius: 10px; background: #f5f5f5;
            flex-shrink: 0; display: flex; align-items: center; justify-content: center;
            color: #ccc;
        }
        .order-item-info { flex: 1; min-width: 0; }
        .order-item-name { font-size: 0.85rem; font-weight: 600; color: #1a1a1a; }
        .order-item-qty { font-size: 0.8rem; color: #888; margin-top: 2px; }
        .order-item-price { font-size: 0.85rem; font-weight: 600; color: #0d542b; white-space: nowrap; }

        .order-line { display: flex; justify-content: space-between; font-size: 0.9rem; padding: 0.35rem 0; }
        .order-line.total { font-size: 1.1rem; font-weight: 700; border-top: 2px solid #e2e2e2; padding-top: 0.75rem; margin-top: 0.5rem; }

        .place-order-btn {
            width: 100%; padding: 0.9rem; background: #0d542b; color: #fff;
            border: none; border-radius: 999px; font-size: 1rem; font-weight: 600;
            cursor: pointer; transition: background 0.2s; margin-top: 1rem;
        }
        .place-order-btn:hover { background: #1b7e44; }
        .place-order-btn:disabled { background: #aaa; cursor: not-allowed; }

        .back-link {
            display: inline-flex; align-items: center; gap: 0.4rem;
            color: #666; font-size: 0.9rem; text-decoration: none; margin-bottom: 1.5rem;
            transition: color 0.2s;
        }
        .back-link:hover { color: #0d542b; }

        .payment-icons { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
        .payment-icons svg { width: 40px; height: 26px; }

        .success-overlay {
            position: fixed; inset: 0; background: rgba(255,255,255,0.95);
            z-index: 300; display: none; align-items: center; justify-content: center;
            flex-direction: column; text-align: center; padding: 2rem;
        }
        .success-overlay.show { display: flex; }
        .success-check { width: 64px; height: 64px; background: #0d542b; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem; }
    </style>
</head>
<body>

    <!-- Success Overlay -->
    <div class="success-overlay" id="successOverlay">
        <div class="success-check">
            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="font-serif text-3xl font-bold text-gray-900 mb-2">Order Placed!</h1>
        <p class="text-gray-500 mb-6">Thank you for your order. You'll receive a confirmation email shortly.</p>
        <a href="index.php" class="px-8 py-3 bg-primary text-white font-semibold rounded-full hover:bg-primary-light transition-colors">
            Continue Shopping
        </a>
    </div>

    <!-- Header -->
    <header class="bg-white border-b border-gray-100">
        <div class="max-w-[1100px] mx-auto px-4 sm:px-6 flex items-center justify-between h-16">
            <a href="index.php" class="flex items-center gap-2">
                <div class="w-8 h-8 bg-gradient-to-br from-primary to-primary-light rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M2 21V19H20V21H2ZM20 8V5H22V8C22 9.1 21.1 10 20 10V9C20.55 9 21 8.55 21 8H20ZM4 14C4 16.21 5.79 18 8 18H14C16.21 18 18 16.21 18 14V12H20V14C20 17.31 17.31 20 14 20H8C4.69 20 2 17.31 2 14V10H4V14ZM17 3H15V1H13V3H5V1H3V3C3 4.1 3.9 5 5 5H17C18.1 5 19 4.1 19 3H17ZM14 7H8V5H14V7Z"/>
                    </svg>
                </div>
                <span class="font-serif text-xl font-bold text-primary">Bunassia</span>
            </a>
            <span class="text-sm text-gray-500 font-medium">Secure Checkout</span>
        </div>
    </header>

    <!-- Checkout Layout -->
    <div class="checkout-layout">
        <!-- Left: Forms -->
        <div>
            <a href="index.php" class="back-link">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to store
            </a>

            <!-- Shipping -->
            <div class="form-section mb-4">
                <h2>Shipping Address</h2>
                <div class="space-y-3">
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="firstName">First Name</label>
                            <input class="form-input" id="firstName" placeholder="John" required>
                        </div>
                        <div>
                            <label class="form-label" for="lastName">Last Name</label>
                            <input class="form-input" id="lastName" placeholder="Doe" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="email">Email</label>
                        <input class="form-input" id="email" type="email" placeholder="john@example.com" required>
                    </div>
                    <div>
                        <label class="form-label" for="phone">Phone</label>
                        <input class="form-input" id="phone" type="tel" placeholder="+1 (555) 000-0000">
                    </div>
                    <div>
                        <label class="form-label" for="address">Address</label>
                        <input class="form-input" id="address" placeholder="123 Coffee Street" required>
                    </div>
                    <div>
                        <label class="form-label" for="apartment">Apartment, suite, etc. (optional)</label>
                        <input class="form-input" id="apartment" placeholder="Suite 101">
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="city">City</label>
                            <input class="form-input" id="city" placeholder="Addis Ababa" required>
                        </div>
                        <div>
                            <label class="form-label" for="state">State / Region</label>
                            <input class="form-input" id="state" placeholder="Ethiopia">
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="zip">ZIP / Postal Code</label>
                            <input class="form-input" id="zip" placeholder="1000" required>
                        </div>
                        <div>
                            <label class="form-label" for="country">Country</label>
                            <select class="form-input" id="country">
                                <option value="US">United States</option>
                                <option value="ET" selected>Ethiopia</option>
                                <option value="UK">United Kingdom</option>
                                <option value="DE">Germany</option>
                                <option value="JP">Japan</option>
                                <option value="CA">Canada</option>
                                <option value="AU">Australia</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment -->
            <div class="form-section">
                <h2>Payment Method</h2>
                <div class="space-y-3">
                    <div class="payment-icons mb-3">
                        <img src="assets/images/payments/visa.svg" alt="Visa" width="50" height="32">
                        <img src="assets/images/payments/mastercard.svg" alt="Mastercard" width="50" height="32">
                        <img src="assets/images/payments/paypal.svg" alt="PayPal" width="50" height="32">
                        <img src="assets/images/payments/googlepay.svg" alt="Google Pay" width="50" height="32">
                    </div>
                    <div>
                        <label class="form-label" for="cardNumber">Card Number</label>
                        <input class="form-input" id="cardNumber" placeholder="4242 4242 4242 4242" maxlength="19" oninput="formatCardNumber(this)">
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="expiry">Expiry Date</label>
                            <input class="form-input" id="expiry" placeholder="MM/YY" maxlength="5" oninput="formatExpiry(this)">
                        </div>
                        <div>
                            <label class="form-label" for="cvc">CVC</label>
                            <input class="form-input" id="cvc" placeholder="123" maxlength="4">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Order Summary -->
        <div>
            <div class="order-summary-card" id="orderSummary">
                <h2>Order Summary</h2>
                <div id="orderItems"></div>
                <div class="order-line"><span>Subtotal</span><span id="orderSubtotal">$0.00</span></div>
                <div class="order-line"><span>Shipping</span><span id="orderShipping">Free</span></div>
                <div class="order-line total"><span>Total</span><span id="orderTotal">$0.00</span></div>
                <button class="place-order-btn" id="placeOrderBtn" onclick="placeOrder()">Place Order</button>
                <p class="text-xs text-gray-400 text-center mt-3">Your order will be processed securely.</p>
            </div>
        </div>
    </div>

    <script>
        // ===== Load cart from localStorage =====
        let cart = JSON.parse(localStorage.getItem('bunassia_cart')) || [];

        function formatPrice(amount) {
            return '$' + amount.toFixed(2);
        }

        function renderOrderSummary() {
            const container = document.getElementById('orderItems');
            const subtotalEl = document.getElementById('orderSubtotal');
            const totalEl = document.getElementById('orderTotal');
            const btn = document.getElementById('placeOrderBtn');

            container.innerHTML = '';

            if (cart.length === 0) {
                container.innerHTML = '<p class="text-gray-400 text-center py-8">Your cart is empty.</p>';
                btn.disabled = true;
                subtotalEl.textContent = '$0.00';
                totalEl.textContent = '$0.00';
                return;
            }

            btn.disabled = false;
            let subtotal = 0;

            cart.forEach(item => {
                const itemTotal = parseFloat(item.price) * item.qty;
                subtotal += itemTotal;
                const div = document.createElement('div');
                div.className = 'order-item';
                div.innerHTML = `
                    <div class="order-item-img">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M18.5 3H6c-1.1 0-2 .9-2 2v5.71c0 3.83 2.95 7.18 6.78 7.29 3.96.12 7.22-3.06 7.22-7v-1h.5c1.93 0 3.5-1.57 3.5-3.5S20.43 3 18.5 3zM16 5v3h-2V5h2zm-6 0v3H8V5h2zM18.5 8H18V5h.5c.83 0 1.5.67 1.5 1.5S19.33 8 18.5 8zM4 19h16v2H4v-2z"/>
                        </svg>
                    </div>
                    <div class="order-item-info">
                        <div class="order-item-name">${item.name}</div>
                        <div class="order-item-qty">Qty: ${item.qty}</div>
                    </div>
                    <div class="order-item-price">${formatPrice(itemTotal)}</div>
                `;
                container.appendChild(div);
            });

            subtotalEl.textContent = formatPrice(subtotal);
            totalEl.textContent = formatPrice(subtotal);
        }

        // ===== Card formatting =====
        function formatCardNumber(input) {
            let val = input.value.replace(/\D/g, '');
            val = val.replace(/(.{4})/g, '$1 ').trim();
            input.value = val;
        }

        function formatExpiry(input) {
            let val = input.value.replace(/\D/g, '');
            if (val.length >= 2) {
                val = val.substring(0, 2) + '/' + val.substring(2);
            }
            input.value = val;
        }

        // ===== Place Order =====
        function placeOrder() {
            const btn = document.getElementById('placeOrderBtn');
            const required = ['firstName', 'lastName', 'email', 'address', 'city', 'zip'];
            let valid = true;

            required.forEach(id => {
                const el = document.getElementById(id);
                if (!el.value.trim()) {
                    el.classList.add('error');
                    valid = false;
                } else {
                    el.classList.remove('error');
                }
            });

            if (!valid) {
                document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth' });
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Processing...';

            setTimeout(() => {
                // Clear cart
                localStorage.removeItem('bunassia_cart');
                document.getElementById('successOverlay').classList.add('show');
            }, 1500);
        }

        // ===== Init =====
        renderOrderSummary();
    </script>
</body>
</html>
