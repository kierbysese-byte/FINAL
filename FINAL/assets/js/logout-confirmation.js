// Logout confirmation functionality
document.addEventListener('DOMContentLoaded', function() {
    // Find all logout links
    const logoutLinks = document.querySelectorAll('a[href*="logout.php"]');
    
    logoutLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Show confirmation dialog
            const confirmed = confirm('Are you sure you want to logout?\n\nYou will need to login again to access your account.');
            
            if (confirmed) {
                // Proceed to logout
                window.location.href = this.href;
            }
            // If not confirmed, do nothing (stay on current page)
        });
    });
});

// Alternative: Function to show custom confirmation modal
function showLogoutConfirmation(logoutUrl) {
    // Create modal overlay
    const overlay = document.createElement('div');
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 9999;
        display: flex;
        justify-content: center;
        align-items: center;
    `;
    
    // Create modal content
    const modal = document.createElement('div');
    modal.style.cssText = `
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        text-align: center;
        max-width: 400px;
        width: 90%;
    `;
    
    modal.innerHTML = `
        <div style="font-size: 3rem; color: #dc3545; margin-bottom: 1rem;">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3 style="margin: 0 0 1rem 0; color: #333;">Confirm Logout</h3>
        <p style="margin: 0 0 1.5rem 0; color: #666;">Are you sure you want to logout from your account?</p>
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <button id="confirmLogout" style="
                background-color: #dc3545;
                color: white;
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 1rem;
            ">Yes, Logout</button>
            <button id="cancelLogout" style="
                background-color: #6c757d;
                color: white;
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 1rem;
            ">Cancel</button>
        </div>
    `;
    
    overlay.appendChild(modal);
    document.body.appendChild(overlay);
    
    // Add event listeners
    document.getElementById('confirmLogout').addEventListener('click', function() {
        window.location.href = logoutUrl;
    });
    
    document.getElementById('cancelLogout').addEventListener('click', function() {
        document.body.removeChild(overlay);
    });
    
    // Close on overlay click
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            document.body.removeChild(overlay);
        }
    });
}

// Usage: Replace logout links with onclick="showLogoutConfirmation('logout.php')"
