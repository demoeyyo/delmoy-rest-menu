/* RESTAURANT MENU, CART & CHECKOUT — assets/js/menu.js */
'use strict';

const configNode = document.getElementById('menu-config');
const MENU_CONFIG = configNode ? JSON.parse(configNode.textContent) : {};
const ITEMS = MENU_CONFIG.items || {};
const CUR = MENU_CONFIG.currency || '₦';
const FEE = Number(MENU_CONFIG.takeawayFee || 0);

let cart = {};
try { cart = JSON.parse(localStorage.getItem('menu_cart') || '{}') || {}; }
catch (error) { cart = {}; }

let timerId = null;
let currentRef = null;

const $ = (id) => document.getElementById(id);
const money = (amount) => CUR + Number(amount || 0).toLocaleString('en-NG', {
    minimumFractionDigits: 2, maximumFractionDigits: 2
});
const otype = () => document.querySelector('input[name="otype"]:checked')?.value || 'eat_in';

function save() {
    try { localStorage.setItem('menu_cart', JSON.stringify(cart)); }
    catch (error) { console.warn('Could not save cart in this browser.', error); }
}
function addToCart(id) { cart[id] = (Number(cart[id]) || 0) + 1; save(); render(); }
function changeQty(id, difference) {
    cart[id] = (Number(cart[id]) || 0) + difference;
    if (cart[id] <= 0) delete cart[id];
    save(); render();
}
function removeItem(id) { delete cart[id]; save(); render(); }
function esc(value) {
    const node = document.createElement('div');
    node.textContent = String(value ?? '');
    return node.innerHTML;
}

function render() {
    let food = 0, drink = 0, count = 0, html = '';
    for (const id in cart) {
        const item = ITEMS[id];
        if (!item) { delete cart[id]; continue; }
        const quantity = Math.max(0, Number(cart[id]) || 0);
        if (!quantity) { delete cart[id]; continue; }
        const subtotal = Number(item.price) * quantity;
        count += quantity;
        if (item.type === 'food') food += subtotal;
        else drink += subtotal;

        html += `
            <div class="row">
                <img src="${esc(item.image)}" alt="${esc(item.name)}">
                <div class="i"><b>${esc(item.name)}</b><br>
                    ${money(item.price)} × ${quantity} = <b>${money(subtotal)}</b>
                </div>
                <div class="qty" aria-label="Quantity controls">
                    <button type="button" aria-label="Decrease ${esc(item.name)}" onclick="changeQty(${Number(id)},-1)">−</button>
                    <span>${quantity}</span>
                    <button type="button" aria-label="Increase ${esc(item.name)}" onclick="changeQty(${Number(id)},1)">+</button>
                </div>
                <button class="remove-item" type="button" aria-label="Remove ${esc(item.name)}" onclick="removeItem(${Number(id)})">✕</button>
            </div>`;
    }

    $('cartList').innerHTML = html || '<p class="empty-cart">Your basket is empty. Add something delicious from the menu.</p>';
    const fee = count > 0 && otype() === 'takeaway' ? FEE : 0;
    $('tFood').textContent = money(food);
    $('tDrink').textContent = money(drink);
    $('tFee').textContent = money(fee);
    $('tGrand').textContent = money(food + drink + fee);
    $('cc').textContent = count;
    $('checkoutBtn').disabled = count === 0;
    save();
}

function openCart() {
    $('overlay').classList.add('show');
    document.body.style.overflow = 'hidden';
    render();
}
function closeCart() {
    $('overlay').classList.remove('show');
    document.body.style.overflow = '';
}
function validWA(value) {
    const number = value.replace(/[\s\-()]/g, '');
    return /^0[789][01]\d{8}$/.test(number)
        || /^\+?234[789][01]\d{8}$/.test(number)
        || /^\+[1-9]\d{9,14}$/.test(number);
}

async function checkout() {
    $('formErr').textContent = '';
    const name = $('cname').value.trim();
    const whatsapp = $('cwa').value.trim();
    if (name.length < 2) { $('formErr').textContent = 'Please enter your full name.'; return; }
    if (!validWA(whatsapp)) { $('formErr').textContent = 'Enter a valid WhatsApp number.'; return; }

    $('checkoutBtn').disabled = true;
    try {
        const response = await fetch('api/checkout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                cart, name, whatsapp, order_type: otype(), notes: $('cnotes').value
            })
        });
        const data = await response.json();
        if (!data.ok) {
            $('formErr').textContent = data.error || 'Checkout failed. Please try again.';
            $('checkoutBtn').disabled = false;
            return;
        }
        currentRef = data.reference;
        $('payAmt').textContent = money(data.grand_total);
        $('payRef').textContent = data.reference;
        $('stepCart').classList.add('hide');
        $('stepPay').classList.remove('hide');
        $('payBody').classList.remove('hide');
        $('expiredBox').classList.add('hide');
        $('doneBox').classList.add('hide');
        $('proof').value = '';
        $('proofErr').textContent = '';
        $('timer').classList.remove('hide');
        startTimer(data.seconds_left);
    } catch (error) {
        $('formErr').textContent = 'Network error. Please try again.';
        $('checkoutBtn').disabled = false;
    }
}

function startTimer(seconds) {
    clearInterval(timerId);
    const endTime = Date.now() + Number(seconds) * 1000;
    const tick = () => {
        const remaining = Math.max(0, Math.round((endTime - Date.now()) / 1000));
        $('timer').textContent = String(Math.floor(remaining / 60)).padStart(2, '0')
            + ':' + String(remaining % 60).padStart(2, '0');
        if (remaining <= 0) { clearInterval(timerId); expire(); }
    };
    tick();
    timerId = setInterval(tick, 250);
}
async function expire() {
    $('payBody').classList.add('hide');
    $('expiredBox').classList.remove('hide');
    if (!currentRef) return;
    const formData = new FormData();
    formData.append('reference', currentRef);
    try { await fetch('api/expire.php', { method: 'POST', body: formData }); }
    catch (error) { console.warn('Could not notify server that payment expired.', error); }
}
function restartCheckout() {
    $('stepPay').classList.add('hide');
    $('stepCart').classList.remove('hide');
    $('checkoutBtn').disabled = false;
    render();
}
async function uploadProof() {
    $('proofErr').textContent = '';
    const file = $('proof').files[0];
    if (!file) { $('proofErr').textContent = 'Please choose your payment screenshot.'; return; }
    if (!file.type.startsWith('image/')) { $('proofErr').textContent = 'Please upload an image file.'; return; }
    if (file.size > 5 * 1024 * 1024) { $('proofErr').textContent = 'File is too large. Maximum size is 5MB.'; return; }

    const formData = new FormData();
    formData.append('reference', currentRef);
    formData.append('proof', file);
    $('uploadBtn').disabled = true;
    try {
        const response = await fetch('api/upload_proof.php', { method: 'POST', body: formData });
        const data = await response.json();
        $('uploadBtn').disabled = false;
        if (!data.ok) {
            if (data.expired) { clearInterval(timerId); expire(); }
            $('proofErr').textContent = data.error || 'Upload failed. Please try again.';
            return;
        }
        clearInterval(timerId);
        $('timer').classList.add('hide');
        $('payBody').classList.add('hide');
        $('doneBox').classList.remove('hide');
        $('waLink').href = data.whatsapp_url;
    } catch (error) {
        $('uploadBtn').disabled = false;
        $('proofErr').textContent = 'Network error. Please try again.';
    }
}
function finishOrder() { cart = {}; save(); location.reload(); }

document.querySelectorAll('input[name="otype"]').forEach((radio) => radio.addEventListener('change', render));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && $('overlay').classList.contains('show')) closeCart();
});
render();
