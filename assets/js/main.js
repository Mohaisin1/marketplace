/* =============================================================
   assets/js/main.js
   Client-side validation, UX helpers, and shared utilities
   ============================================================= */

'use strict';

/* -------------------------------------------------------------
   1. UTILITY — Password show/hide toggle
      Used by login.php and register.php
   ------------------------------------------------------------- */
function togglePass(inputId, btn) {
    const inp     = document.getElementById(inputId);
    const showing = inp.type === 'text';
    inp.type      = showing ? 'password' : 'text';
    btn.innerHTML = showing
        ? '<i class="bi bi-eye"></i>'
        : '<i class="bi bi-eye-slash"></i>';
}

/* -------------------------------------------------------------
   2. GENERIC FORM VALIDATION
      Marks required fields empty on submit and scrolls to
      the first invalid field.
   ------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', () => {

    /* -- 2a. Highlight empty required fields on any form -- */
    document.querySelectorAll('form[novalidate]').forEach(form => {
        form.addEventListener('submit', e => {
            let firstInvalid = null;

            form.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    firstInvalid = firstInvalid ?? field;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        // Remove invalid class as the user types
        form.querySelectorAll('[required]').forEach(field => {
            field.addEventListener('input', () => {
                if (field.value.trim()) field.classList.remove('is-invalid');
            });
        });
    });

    /* ---------------------------------------------------------
       3. REGISTER PAGE — password strength + match check
       --------------------------------------------------------- */
    const regPass    = document.getElementById('regPass');
    const confirmPass= document.getElementById('confirmPass');
    const strengthBar= document.getElementById('strengthBar');
    const strengthLbl= document.getElementById('strengthLabel');
    const matchMsg   = document.getElementById('matchMsg');

    if (regPass && strengthBar) {
        regPass.addEventListener('input', () => {
            const v = regPass.value;
            let score = 0;
            if (v.length >= 8)          score++;
            if (/[A-Z]/.test(v))        score++;
            if (/[0-9]/.test(v))        score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;

            const levels = [
                ['0%',   'bg-secondary', ''],
                ['25%',  'bg-danger',    'Weak'],
                ['50%',  'bg-warning',   'Fair'],
                ['75%',  'bg-info',      'Good'],
                ['100%', 'bg-success',   'Strong'],
            ];
            strengthBar.style.width  = levels[score][0];
            strengthBar.className    = 'progress-bar ' + levels[score][1];
            strengthLbl.textContent  = levels[score][2];
        });
    }

    if (confirmPass && regPass) {
        confirmPass.addEventListener('input', () => {
            const match = confirmPass.value === regPass.value;
            confirmPass.classList.toggle('is-invalid', !match && confirmPass.value !== '');
            if (matchMsg) matchMsg.textContent = match ? '' : 'Passwords do not match.';
        });
    }

    /* ---------------------------------------------------------
       4. CHECKOUT PAGE — card number formatter (spaces every 4)
       --------------------------------------------------------- */
    const cardInput = document.getElementById('cardNum');
    if (cardInput) {
        cardInput.addEventListener('input', function () {
            const digits = this.value.replace(/\D/g, '').substring(0, 16);
            this.value   = digits.match(/.{1,4}/g)?.join(' ') ?? digits;
        });

        // Expiry MM/YY auto-slash
        const expiry = document.querySelector('input[name="expiry"]');
        if (expiry) {
            expiry.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '').substring(0, 4);
                if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
                this.value = v;
            });
        }
    }

    /* ---------------------------------------------------------
       5. PRODUCT / EDIT PAGE — live image URL preview
       --------------------------------------------------------- */
    const imgInput   = document.getElementById('imageUrlInput');
    const imgPreview = document.getElementById('imagePreview');

    if (imgInput && imgPreview) {
        imgInput.addEventListener('input', function () {
            const url = this.value.trim();
            if (url) {
                imgPreview.src          = url;
                imgPreview.style.display= 'block';
                imgPreview.onerror      = () => {
                    imgPreview.src = '/assets/img/placeholder.png';
                };
            } else {
                imgPreview.style.display = 'none';
            }
        });
    }

    /* ---------------------------------------------------------
       6. PRODUCTS PAGE — auto-submit filters on select change
          (category, condition, sort dropdowns)
       --------------------------------------------------------- */
    const filterForm = document.querySelector('form[action="/marketplace/products.php"]');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(sel => {
            sel.addEventListener('change', () => filterForm.submit());
        });
    }

    /* ---------------------------------------------------------
       7. CART PAGE — warn before leaving with items in cart
       --------------------------------------------------------- */
    const cartForm = document.querySelector('form[action="/marketplace/checkout.php"]');
    if (cartForm) {
        window.addEventListener('beforeunload', e => {
            // Only warn if navigating away (not submitting checkout)
            if (!cartForm.dataset.submitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        cartForm.addEventListener('submit', () => {
            cartForm.dataset.submitting = 'true';
        });
    }

    /* ---------------------------------------------------------
       8. GLOBAL — auto-dismiss flash alerts after 4 seconds
       --------------------------------------------------------- */
    document.querySelectorAll('.alert.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert?.close();
        }, 4000);
    });

    /* ---------------------------------------------------------
       9. PRODUCT DETAIL — thumbnail click swaps main image
          (fallback JS in case inline onclick isn't used)
       --------------------------------------------------------- */
    document.querySelectorAll('.thumb-alt').forEach(thumb => {
        thumb.addEventListener('click', () => {
            const main = document.getElementById('mainImage');
            if (main) main.src = thumb.src;
        });
    });

});