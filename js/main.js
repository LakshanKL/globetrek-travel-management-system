/* GlobeTrek Adventures - Main JavaScript
   NOTE: Dropdown menu is handled inline in header.php
   This file handles all other UI interactions */

document.addEventListener('DOMContentLoaded', function () {

    // ── Auto-hide alerts after 5 seconds ──────────────────
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (a) {
            a.style.transition = 'opacity 0.6s ease';
            a.style.opacity = '0';
            setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 650);
        });
    }, 5000);

    // ── Travel date minimum = tomorrow ────────────────────
    var td = document.getElementById('travel_date');
    var rd = document.getElementById('return_date');
    if (td) {
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        td.min = tomorrow.toISOString().split('T')[0];
        td.addEventListener('change', function () {
            if (rd) rd.min = this.value;
        });
    }

    // ── Booking price calculator ───────────────────────────
    var np  = document.getElementById('num_persons');
    var ppp = document.getElementById('price_per_person');
    var tpd = document.getElementById('total_price_display');
    if (np && ppp && tpd) {
        np.addEventListener('input', function () {
            var total = parseFloat(this.value || 1) * parseFloat(ppp.value || 0);
            tpd.textContent = 'LKR ' + total.toLocaleString('en-US', { minimumFractionDigits: 2 });
            var ht = document.getElementById('calculated_total');
            if (ht) ht.value = total;
        });
    }

    // ── Delete confirmation ────────────────────────────────
    document.querySelectorAll('.confirm-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('Delete this record? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ── Card number formatter (xxxx xxxx xxxx xxxx) ───────
    var cn = document.getElementById('card_number');
    if (cn) {
        cn.addEventListener('input', function () {
            var v = this.value.replace(/\D/g, '').substring(0, 16);
            var parts = v.match(/.{1,4}/g);
            this.value = parts ? parts.join(' ') : v;
        });
    }

    // ── Expiry date formatter (MM/YY) ─────────────────────
    var ex = document.getElementById('expiry_date');
    if (ex) {
        ex.addEventListener('input', function () {
            var v = this.value.replace(/\D/g, '');
            if (v.length >= 2) v = v.substring(0, 2) + '/' + v.substring(2, 4);
            this.value = v;
        });
    }

    // ── Card preview ──────────────────────────────────────
    var cardNumEl  = document.getElementById('card_number');
    var cardNameEl = document.getElementById('card_name');
    var expiryEl   = document.getElementById('expiry_date');
    var dispNum    = document.getElementById('card-display');
    var dispName   = document.getElementById('name-display');
    var dispExp    = document.getElementById('expiry-display');

    if (cardNumEl && dispNum) {
        cardNumEl.addEventListener('input', function () {
            dispNum.textContent = this.value || '•••• •••• •••• ••••';
        });
    }
    if (cardNameEl && dispName) {
        cardNameEl.addEventListener('input', function () {
            dispName.textContent = this.value.toUpperCase() || 'YOUR NAME';
        });
    }
    if (expiryEl && dispExp) {
        expiryEl.addEventListener('input', function () {
            dispExp.textContent = this.value || 'MM/YY';
        });
    }

});

// ── Utility functions (called from onclick attributes) ───

// Show/hide a form section by ID
function toggleForm(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
}

// Payment method toggle - show card or bank section
function togglePaymentFields() {
    var method = document.getElementById('payment_method');
    if (!method) return;
    var val  = method.value;
    var cs   = document.getElementById('card-section');
    var bs   = document.getElementById('bank-section');
    if (cs) cs.style.display = (val === 'credit_card' || val === 'debit_card') ? 'block' : 'none';
    if (bs) bs.style.display = (val === 'bank_transfer') ? 'block' : 'none';
}

// Print current page
function printPage() {
    window.print();
}
