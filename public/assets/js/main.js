// FILE: /public/assets/js/main.js

// CSRF Token Helper
function getCsrfToken() {
    const input = document.querySelector('input[name="csrf_token"]');
    return input ? input.value : '';
}

// AJAX Helper
function ajax(url, method, data, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url, true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    callback(null, response);
                } catch (e) {
                    callback(null, xhr.responseText);
                }
            } else {
                callback(xhr.statusText, null);
            }
        }
    };

    xhr.send(data ? JSON.stringify(data) : null);
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(function(input) {
        if (!input.value.trim()) {
            input.style.borderColor = 'red';
            isValid = false;
        } else {
            input.style.borderColor = '#ddd';
        }
    });

    return isValid;
}

// Show Alert
function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type;
    alertDiv.textContent = message;

    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);

        setTimeout(function() {
            alertDiv.remove();
        }, 5000);
    }
}

// Confirm Action
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Format Date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

// Signature Canvas Implementation
if (document.getElementById('signature-canvas')) {
    const canvas = document.getElementById('signature-canvas');
    const ctx = canvas.getContext('2d');
    let drawing = false;

    canvas.addEventListener('mousedown', function(e) {
        drawing = true;
        ctx.beginPath();
        ctx.moveTo(e.offsetX, e.offsetY);
    });

    canvas.addEventListener('mousemove', function(e) {
        if (drawing) {
            ctx.lineTo(e.offsetX, e.offsetY);
            ctx.stroke();
        }
    });

    canvas.addEventListener('mouseup', function() {
        drawing = false;
    });

    canvas.addEventListener('mouseleave', function() {
        drawing = false;
    });

    // Touch support
    canvas.addEventListener('touchstart', function(e) {
        e.preventDefault();
        const touch = e.touches[0];
        const rect = canvas.getBoundingClientRect();
        drawing = true;
        ctx.beginPath();
        ctx.moveTo(touch.clientX - rect.left, touch.clientY - rect.top);
    });

    canvas.addEventListener('touchmove', function(e) {
        e.preventDefault();
        if (drawing) {
            const touch = e.touches[0];
            const rect = canvas.getBoundingClientRect();
            ctx.lineTo(touch.clientX - rect.left, touch.clientY - rect.top);
            ctx.stroke();
        }
    });

    canvas.addEventListener('touchend', function() {
        drawing = false;
    });

    // Clear button
    const clearBtn = document.getElementById('clear-signature');
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        });
    }
}

// Envelope Signer Management
function addSigner() {
    const container = document.getElementById('signers-container');
    if (!container) return;

    const signerCount = container.children.length + 1;
    const signerHtml = `
        <div class="card signer-item">
            <h4>Signer ${signerCount}</h4>
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="signers[${signerCount}][name]" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="signers[${signerCount}][email]" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <input type="text" name="signers[${signerCount}][role_name]" class="form-control" value="Signer">
            </div>
            <button type="button" class="btn btn-danger" onclick="removeSigner(this)">Remove</button>
        </div>
    `;

    container.insertAdjacentHTML('beforeend', signerHtml);
}

function removeSigner(btn) {
    btn.closest('.signer-item').remove();
}

// Document ready
document.addEventListener('DOMContentLoaded', function() {
    // Add signer button
    const addSignerBtn = document.getElementById('add-signer-btn');
    if (addSignerBtn) {
        addSignerBtn.addEventListener('click', addSigner);
    }

    // Envelope send confirmation
    const sendEnvelopeBtns = document.querySelectorAll('.send-envelope-btn');
    sendEnvelopeBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            confirmAction('Are you sure you want to send this envelope?', function() {
                window.location.href = btn.href;
            });
        });
    });
});
