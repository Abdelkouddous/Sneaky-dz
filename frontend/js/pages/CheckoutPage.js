import { store } from '../core/store.js';
import { formatCurrency } from '../utils/helpers.js';
import { validateInput, validators } from '../utils/validators.js';

export class CheckoutPage {
  constructor() {
    this.currentStep = 1;
    this.formData = {
      shipping: {},
      payment: {}
    };
  }

  async render() {
    const cart = store.getState().cart;
    if (cart.length === 0) {
      window.location.hash = '/cart';
      return '';
    }

    return `
      <div class="container checkout-page a-fade-in" id="checkout-container">
        <h1 class="u-mb-8 u-text-center">Checkout</h1>
        
        <div class="stepper">
          <div class="stepper__step stepper__step--active" id="step-1-ind">
            <div class="stepper__circle">1</div>
            <span class="stepper__label">Shipping</span>
          </div>
          <div class="stepper__line" id="line-1"></div>
          <div class="stepper__step" id="step-2-ind">
            <div class="stepper__circle">2</div>
            <span class="stepper__label">Payment</span>
          </div>
          <div class="stepper__line" id="line-2"></div>
          <div class="stepper__step" id="step-3-ind">
            <div class="stepper__circle">3</div>
            <span class="stepper__label">Review</span>
          </div>
        </div>

        <div class="checkout__layout">
          <!-- Forms Area -->
          <div class="checkout__content">
            <!-- Step 1: Shipping -->
            <form id="shipping-form" class="checkout-section">
              <h2 class="checkout-section__title">Shipping Address</h2>
              
              <div class="grid grid--2">
                <div class="form-group">
                  <label class="form-label">First Name</label>
                  <input type="text" class="form-input" name="firstName" required>
                  <div class="form-error">Required</div>
                </div>
                <div class="form-group">
                  <label class="form-label">Last Name</label>
                  <input type="text" class="form-input" name="lastName" required>
                  <div class="form-error">Required</div>
                </div>
              </div>
              
              <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-input" name="email" required>
                <div class="form-error">Valid email required</div>
              </div>
              
              <div class="form-group">
                <label class="form-label">Address</label>
                <input type="text" class="form-input" name="address" required>
                <div class="form-error">Required</div>
              </div>
              
              <div class="grid grid--2">
                <div class="form-group">
                  <label class="form-label">Wilaya</label>
                  <select class="form-input" name="city" required>
                    <option value="" disabled selected>Select your wilaya</option>
                    <option value="16 - Alger">16 - Alger</option>
                    <option value="31 - Oran">31 - Oran</option>
                    <option value="25 - Constantine">25 - Constantine</option>
                    <option value="23 - Annaba">23 - Annaba</option>
                    <option value="09 - Blida">09 - Blida</option>
                    <option value="19 - Setif">19 - Setif</option>
                    <option value="15 - Tizi Ouzou">15 - Tizi Ouzou</option>
                    <option value="06 - Bejaia">06 - Bejaia</option>
                    <option value="13 - Tlemcen">13 - Tlemcen</option>
                    <option value="05 - Batna">05 - Batna</option>
                    <option value="35 - Boumerdes">35 - Boumerdes</option>
                    <option value="42 - Tipaza">42 - Tipaza</option>
                    <option value="07 - Biskra">07 - Biskra</option>
                    <option value="30 - Ouargla">30 - Ouargla</option>
                    <option value="21 - Skikda">21 - Skikda</option>
                    <option value="10 - Bouira">10 - Bouira</option>
                    <option value="02 - Chlef">02 - Chlef</option>
                    <option value="17 - Djelfa">17 - Djelfa</option>
                    <option value="22 - Sidi Bel Abbes">22 - Sidi Bel Abbes</option>
                    <option value="27 - Mostaganem">27 - Mostaganem</option>
                  </select>
                  <div class="form-error">Required</div>
                </div>
                <div class="form-group">
                  <label class="form-label">Postal Code</label>
                  <input type="text" class="form-input" name="zip" required>
                  <div class="form-error">Required</div>
                </div>
              </div>
              
              <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="form-input" name="phone" required>
                <div class="form-error">Valid phone required</div>
              </div>

              <div class="checkout-actions" style="justify-content: flex-end;">
                <button type="submit" class="btn btn--primary">Continue to Payment</button>
              </div>
            </form>

            <!-- Step 2: Payment -->
            <form id="payment-form" class="checkout-section u-hidden">
              <h2 class="checkout-section__title">Payment Method</h2>
              
              <div class="payment-methods">
                <label class="payment-method payment-method--active">
                  <div class="payment-method__header">
                    <input type="radio" name="paymentType" value="cod" class="form-check__input" checked>
                    <span class="u-font-bold">Cash on Delivery (COD)</span>
                    <div class="payment-method__icon">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2"></circle><path d="M6 12h.01M18 12h.01"></path></svg>
                    </div>
                  </div>
                  <div class="payment-method__details">
                    <p class="u-color-secondary">Pay in DZD upon delivery anywhere in Algeria.</p>
                  </div>
                </label>

                <label class="payment-method">
                  <div class="payment-method__header">
                    <input type="radio" name="paymentType" value="edahabia_demo" class="form-check__input">
                    <span class="u-font-bold">Edahabia (Demo)</span>
                    <span class="badge badge--new" style="margin-left: var(--space-2);">DEMO MODE — No real charge</span>
                    <div class="payment-method__icon">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                    </div>
                  </div>
                  <div class="payment-method__details">
                    <div class="form-group">
                      <label class="form-label">Demo Edahabia Card Number</label>
                      <input type="text" class="form-input" name="cardNumber" value="6280 0000 0000 1234" placeholder="6280 0000 0000 1234" maxlength="19">
                    </div>
                    <div class="grid grid--2">
                      <div class="form-group">
                        <label class="form-label">Expiry Date</label>
                        <input type="text" class="form-input" name="cardExpiry" value="12/28" placeholder="MM/YY" maxlength="5">
                      </div>
                      <div class="form-group">
                        <label class="form-label">RIP / Demo OTP</label>
                        <input type="text" class="form-input" name="edahabiaOtp" placeholder="Demo OTP: 123456" maxlength="20">
                      </div>
                    </div>
                    <p class="u-color-secondary" style="font-size: 0.875rem;">Simulated Algérie Poste Edahabia / RIP OTP verification — no real charge will be made.</p>
                  </div>
                </label>
              </div>

              <div class="checkout-actions">
                <button type="button" class="btn btn--ghost" id="btn-back-1">Back</button>
                <button type="submit" class="btn btn--primary">Review Order</button>
              </div>
            </form>

            <!-- Step 3: Review -->
            <div id="review-section" class="checkout-section u-hidden">
              <h2 class="checkout-section__title">Review Your Order</h2>
              
              <div class="review-block">
                <div class="review-block__header">
                  <span class="review-block__title">Shipping Address</span>
                  <a href="#" class="review-block__edit" id="edit-shipping">Edit</a>
                </div>
                <div class="review-block__content" id="review-shipping-details">
                  <!-- Filled by JS -->
                </div>
              </div>

              <div class="review-block">
                <div class="review-block__header">
                  <span class="review-block__title">Payment Method</span>
                  <a href="#" class="review-block__edit" id="edit-payment">Edit</a>
                </div>
                <div class="review-block__content" id="review-payment-details">
                  <!-- Filled by JS -->
                </div>
              </div>

              <div class="order-mini-list" id="review-items">
                <!-- Filled by JS -->
              </div>

              <div class="checkout-actions" style="justify-content: flex-end;">
                <button type="button" class="btn btn--primary btn--lg" id="btn-place-order">Place Order</button>
              </div>
            </div>
            
            <!-- Success Message -->
            <div id="success-section" class="checkout-section u-hidden u-text-center" style="padding: var(--space-16) var(--space-8);">
              <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2" class="u-mb-6"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
              <h2 class="u-mb-4">Order Confirmed!</h2>
              <p class="u-color-secondary u-mb-4">Thank you for your purchase. Your order number is <strong id="order-number" class="u-color-text"></strong>. We'll email you an order confirmation with details and tracking info.</p>
              <p id="order-token-wrap" class="u-color-secondary u-mb-8 u-hidden">Order Reference Token: <code id="order-token" class="u-color-text u-font-bold"></code></p>
              <a href="#/dashboard" class="btn btn--primary">View Order Status</a>
            </div>
          </div>

          <!-- Summary Sidebar -->
          <div id="checkout-summary-wrap">
            <div class="cart-summary" id="checkout-summary">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>
      </div>
    `;
  }

  async afterRender() {
    this.renderSummary();
    this.bindEvents();
  }

  renderSummary() {
    const container = document.getElementById('checkout-summary');
    if (!container) return;
    
    const cart = store.getState().cart;
    const subtotal = store.getCartTotal();
    const shipping = subtotal > 2500000 ? 0 : 100000;
    const tax = Math.round(subtotal * 0.19);
    const total = subtotal + shipping + tax;

    container.innerHTML = `
      <h2 class="cart-summary__title">Order Summary</h2>
      <div class="cart-summary__row">
        <span>Items (${store.getCartCount()})</span>
        <span>${formatCurrency(subtotal)}</span>
      </div>
      <div class="cart-summary__row">
        <span>Shipping</span>
        <span>${shipping === 0 ? 'Free' : formatCurrency(shipping)}</span>
      </div>
      <div class="cart-summary__row">
        <span>Estimated Tax</span>
        <span>${formatCurrency(tax)}</span>
      </div>
      <div class="cart-summary__total">
        <span>Total</span>
        <span>${formatCurrency(total)}</span>
      </div>
    `;
  }

  renderReviewItems() {
    const container = document.getElementById('review-items');
    const cart = store.getState().cart;
    
    container.innerHTML = cart.map(item => `
      <div class="order-mini-item">
        <img src="${item.product.image}" alt="" class="order-mini-item__image">
        <div class="order-mini-item__info">
          <div class="order-mini-item__name">${item.product.name}</div>
          <div class="order-mini-item__meta">Size: ${item.size} | Color: <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:${item.color};"></span> | Qty: ${item.quantity}</div>
        </div>
        <div class="order-mini-item__price">${formatCurrency(item.product.price * item.quantity)}</div>
      </div>
    `).join('');
  }

  setStep(step) {
    this.currentStep = step;
    
    // UI Updates
    document.getElementById('shipping-form').classList.toggle('u-hidden', step !== 1);
    document.getElementById('payment-form').classList.toggle('u-hidden', step !== 2);
    document.getElementById('review-section').classList.toggle('u-hidden', step !== 3);
    document.getElementById('success-section').classList.add('u-hidden');
    
    document.getElementById('checkout-summary-wrap').classList.remove('u-hidden');
    
    // Stepper updates
    for (let i = 1; i <= 3; i++) {
      const ind = document.getElementById(`step-${i}-ind`);
      const line = document.getElementById(`line-${i}`);
      
      if (ind) {
        ind.classList.remove('stepper__step--active', 'stepper__step--completed');
        if (i < step) ind.classList.add('stepper__step--completed');
        if (i === step) ind.classList.add('stepper__step--active');
      }
      
      if (line) {
        line.classList.toggle('stepper__line--active', i < step);
      }
    }
  }

  bindEvents() {
    // Payment method toggles
    const paymentRadios = document.querySelectorAll('input[name="paymentType"]');
    paymentRadios.forEach(radio => {
      radio.addEventListener('change', (e) => {
        document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('payment-method--active'));
        e.target.closest('.payment-method').classList.add('payment-method--active');
      });
    });

    // Form 1 Submit
    document.getElementById('shipping-form')?.addEventListener('submit', (e) => {
      e.preventDefault();
      
      // Basic validation mock
      const fd = new FormData(e.target);
      this.formData.shipping = Object.fromEntries(fd.entries());
      
      document.getElementById('review-shipping-details').innerHTML = `
        ${this.formData.shipping.firstName} ${this.formData.shipping.lastName}<br>
        ${this.formData.shipping.address}<br>
        ${this.formData.shipping.city}, ${this.formData.shipping.zip}<br>
        ${this.formData.shipping.email} | ${this.formData.shipping.phone}
      `;
      
      this.setStep(2);
      window.scrollTo(0, 0);
    });

    // Back to 1
    document.getElementById('btn-back-1')?.addEventListener('click', () => {
      this.setStep(1);
    });

    // Form 2 Submit
    document.getElementById('payment-form')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      this.formData.payment = Object.fromEntries(fd.entries());
      
      const type = this.formData.payment.paymentType || 'cod';
      const isEdahabia = type === 'edahabia_demo';
      const label = isEdahabia ? 'Edahabia (Demo)' : 'Cash on Delivery';
      const details = isEdahabia
        ? `DEMO MODE — No real charge • Card ending in ${(this.formData.payment.cardNumber || '1234').slice(-4)}`
        : 'Pay in DZD upon delivery anywhere in Algeria.';

      document.getElementById('review-payment-details').innerHTML = `
        <div class="u-font-bold">${label}</div>
        <div>${details}</div>
      `;
      
      this.renderReviewItems();
      this.setStep(3);
      window.scrollTo(0, 0);
    });

    // Edit buttons on review
    document.getElementById('edit-shipping')?.addEventListener('click', (e) => { e.preventDefault(); this.setStep(1); });
    document.getElementById('edit-payment')?.addEventListener('click', (e) => { e.preventDefault(); this.setStep(2); });

    // Place Order
    document.getElementById('btn-place-order')?.addEventListener('click', async (e) => {
      const btn = e.target;
      btn.classList.add('btn--loading');
      btn.disabled = true;
      
      const cart = store.getState().cart;
      const orderPayload = {
        first_name: this.formData.shipping.firstName,
        last_name: this.formData.shipping.lastName,
        email: this.formData.shipping.email,
        phone: this.formData.shipping.phone,
        shipping_address: this.formData.shipping.address,
        city: this.formData.shipping.city,
        postal_code: this.formData.shipping.zip,
        payment_method: this.formData.payment.paymentType || 'cod',
        items: cart.map(item => ({
          product_id: Number(item.product.id),
          product_name: item.product.name,
          quantity: item.quantity,
          size: String(item.size),
          color: item.color || null,
          price: Number(item.product.price)
        }))
      };

      try {
        const response = await fetch('/api/v1/orders', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: JSON.stringify(orderPayload)
        });

        if (response.status === 429) {
          alert('Rate limit exceeded: You can only place up to 5 orders per minute. Please try again shortly.');
          return;
        }

        if (!response.ok) {
          const errData = await response.json().catch(() => ({}));
          throw new Error(errData.message || 'Failed to place order');
        }

        const data = await response.json();
        const orderData = data.data || data;

        // Persist order in local store history and clear cart
        store.clearCart();
        store.state.orders.unshift({
          id: orderData.order_number,
          order_token: orderData.order_token,
          items: [...cart],
          total: orderData.total || store.getCartTotal(),
          status: orderData.status || 'pending',
          date: Date.now(),
          shipping: this.formData.shipping
        });
        store.notify('orders', store.state.orders);

        document.getElementById('review-section').classList.add('u-hidden');
        document.getElementById('checkout-summary-wrap').classList.add('u-hidden');
        document.getElementById('success-section').classList.remove('u-hidden');
        document.getElementById('order-number').textContent = orderData.order_number;

        const tokenWrap = document.getElementById('order-token-wrap');
        const tokenEl = document.getElementById('order-token');
        if (orderData.order_token && tokenWrap && tokenEl) {
          tokenEl.textContent = orderData.order_token;
          tokenWrap.classList.remove('u-hidden');
        }
        
        document.querySelector('.stepper').style.display = 'none';
        window.scrollTo(0, 0);
      } catch (err) {
        console.error('Checkout error:', err);
        alert(err.message || 'An error occurred while processing your order.');
      } finally {
        btn.classList.remove('btn--loading');
        btn.disabled = false;
      }
    });
  }
}
