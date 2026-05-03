<?php $title = 'Make Payment — SwiftPHP'; ?>

<div class="payment-wrap">
    <div class="card">
        <h2 class="card-title">💳 Send Payment</h2>
        <p style="color:var(--color-muted);font-size:.9rem;margin-bottom:1rem;">
            Supports all Tanzania mobile money networks — auto-detected from your number.
        </p>

        <div class="provider-badges">
            <span class="badge badge-mpesa">M-Pesa</span>
            <span class="badge badge-tigo">Tigo Pesa</span>
            <span class="badge badge-airtel">Airtel Money</span>
            <span class="badge badge-halotel">Halopesa</span>
        </div>

        <div id="alert-box" style="display:none;" class="alert"></div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" class="form-control"
                   placeholder="e.g. 0712345678 or 0656789012">
            <p id="network-label" style="font-size:.8rem;color:var(--color-muted);margin-top:.3rem;"></p>
        </div>

        <div class="form-group">
            <label for="amount">Amount (TZS)</label>
            <input type="number" id="amount" class="form-control"
                   placeholder="e.g. 5000" min="100">
        </div>

        <button onclick="processPayment()" class="btn-primary btn-full" id="pay-btn">
            Pay Now
        </button>

        <div id="result" style="display:none;margin-top:1.5rem;padding:1rem;background:#f1f5f9;border-radius:var(--radius-sm);font-size:.85rem;"></div>
    </div>
</div>

<script>
// Detect network from phone prefix
const networks = {
    '074':'M-Pesa 🟢','075':'M-Pesa 🟢','076':'M-Pesa 🟢',
    '071':'Tigo Pesa 🟠','065':'Tigo Pesa 🟠','067':'Tigo Pesa 🟠',
    '068':'Airtel Money 🔴','069':'Airtel Money 🔴','078':'Airtel Money 🔴',
    '062':'Halopesa 🔵','061':'Halopesa 🔵',
};

document.getElementById('phone').addEventListener('input', function() {
    const val   = this.value.replace(/\D/,'');
    const pre   = val.startsWith('255') ? '0' + val.slice(3,6) : val.slice(0,3);
    const label = document.getElementById('network-label');
    label.textContent = networks[pre] ? 'Network detected: ' + networks[pre] : '';
});

async function processPayment() {
    const phone  = document.getElementById('phone').value.trim();
    const amount = document.getElementById('amount').value.trim();
    const btn    = document.getElementById('pay-btn');
    const box    = document.getElementById('alert-box');
    const result = document.getElementById('result');

    if (!phone || !amount) {
        showAlert('Please fill in all fields.', 'error');
        return;
    }

    btn.textContent = 'Processing…';
    btn.disabled    = true;
    box.style.display = 'none';

    const form = new FormData();
    form.append('phone', phone);
    form.append('amount', amount);
    form.append('_csrf', '<?= csrf_token() ?>');

    try {
        const res  = await fetch(<?= json_encode(url('pay/process')) ?>, { method: 'POST', body: form });
        const data = await res.json();

        if (data.success) {
            showAlert('✅ Payment request sent! Check your phone and enter your PIN.', 'success');
            result.style.display = 'block';
            result.textContent = 'Reference: ' + data.reference;
        } else {
            showAlert('❌ Payment failed. Please try again.', 'error');
            result.style.display = 'block';
            result.textContent = JSON.stringify(data.result, null, 2);
        }
    } catch (e) {
        showAlert('Network error. Please try again.', 'error');
    }

    btn.textContent = 'Pay Now';
    btn.disabled    = false;
}

function showAlert(msg, type) {
    const box = document.getElementById('alert-box');
    box.className = 'alert alert-' + type;
    box.textContent = msg;
    box.style.display = 'block';
}
</script>
