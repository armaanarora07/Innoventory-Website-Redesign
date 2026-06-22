<?php
// Toast Notifications Include
?>
<style>
/* Toast Notification System */
#toast-container {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 10px;
    pointer-events: none;
}

.toast {
    min-width: 250px;
    max-width: 400px;
    background-color: #333;
    color: #fff;
    border-radius: 6px;
    padding: 16px 20px;
    font-size: 1rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    opacity: 0;
    transform: translateX(120%);
    transition: opacity 0.3s ease, transform 0.3s ease;
    pointer-events: auto;
}

.toast.show {
    opacity: 1;
    transform: translateX(0);
}

.toast-success { background-color: #28a745; }
.toast-error { background-color: #dc3545; }
.toast-warning { background-color: #ffc107; color: #212529; }

.toast-content {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    flex: 1;
    line-height: 1.4;
}

.toast-msg {
    white-space: pre-line;
}

.toast-icon {
    font-size: 1.2rem;
    font-weight: bold;
    margin-top: -2px;
}

.toast-close {
    background: none;
    border: none;
    color: inherit;
    font-size: 1.4rem;
    cursor: pointer;
    opacity: 0.7;
    margin-left: 10px;
    padding: 0;
    line-height: 1;
}

.toast-close:hover {
    opacity: 1;
}
</style>

<div id="toast-container"></div>

<script>
let currentToastTimer = null;

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    
    // Enforce single-toast strategy: immediately remove any existing toasts
    container.innerHTML = '';
    if (currentToastTimer) {
        clearTimeout(currentToastTimer);
        currentToastTimer = null;
    }
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let icon = '';
    if (type === 'success') icon = '✓';
    else if (type === 'error') icon = '✕';
    else if (type === 'warning') icon = '⚠';
    
    // Prevent XSS from injected messages by assigning textContent instead of innerHTML for message
    toast.innerHTML = `
        <div class="toast-content">
            <span class="toast-icon">${icon}</span>
            <span class="toast-msg"></span>
        </div>
        <button class="toast-close" aria-label="Close">&times;</button>
    `;
    toast.querySelector('.toast-msg').textContent = message;
    
    container.appendChild(toast);
    
    // Trigger animation
    requestAnimationFrame(() => {
        setTimeout(() => toast.classList.add('show'), 10);
    });
    
    // Auto remove timing: 3 seconds for success, 4 seconds for error
    const duration = type === 'success' ? 3000 : 4000;
    
    currentToastTimer = setTimeout(() => {
        removeToast(toast);
    }, duration);
    
    // Manual close
    toast.querySelector('.toast-close').addEventListener('click', () => {
        if (currentToastTimer) clearTimeout(currentToastTimer);
        removeToast(toast);
    });
}

function removeToast(toast) {
    toast.classList.remove('show');
    toast.addEventListener('transitionend', () => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    });
}

// Global hook to show toasts from PHP variables
document.addEventListener('DOMContentLoaded', () => {
    <?php
    // Read from URL params if present
    if (isset($_GET['msg'])) {
        // Use PHP to json_encode to pass safely to JS
        echo "showToast(" . json_encode($_GET['msg']) . ", 'success');\n";
    }
    if (isset($_GET['error'])) {
        echo "showToast(" . json_encode($_GET['error']) . ", 'error');\n";
    }
    
    // Read from global variables if defined before including this file
    global $success_message, $error_message;
    if (!empty($success_message)) {
        echo "showToast(" . json_encode($success_message) . ", 'success');\n";
    }
    if (!empty($error_message)) {
        echo "showToast(" . json_encode($error_message) . ", 'error');\n";
    }
    ?>
});
</script>
