<?php
// notice_modal.php
require_once('./config/database.php');

/* Retrieve General settings */
$stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle the "don't show again" action
if (isset($_POST['dont_show_again'])) {
    $_SESSION['notice_modal_poup'] = false;
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
?>

<!-- Custom Modal CSS -->
<style>
    /* Modal Overlay */
    .custom-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        backdrop-filter: blur(5px);
        z-index: 9998;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: fadeIn 0.3s ease;
    }
    
    /* Modal Container */
    .custom-modal {
        background: white;
        border-radius: 24px;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        animation: slideUp 0.3s ease;
        z-index: 9999;
    }
    
    /* Modal Header */
    .custom-modal-header {
        background: linear-gradient(135deg, #0B3B3B 0%, #1B5E5E 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 24px 24px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .custom-modal-header h5 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .custom-modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: background 0.3s;
    }
    
    .custom-modal-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    
    /* Modal Body */
    .custom-modal-body {
        padding: 2rem 1.5rem;
        text-align: center;
    }
    
    .custom-modal-body h2 {
        margin-bottom: 1rem;
        font-size: 1.5rem;
        color: #333;
    }
    
    .notice-date {
        color: #28a745;
        font-weight: 800;
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }
    
    .notice-message {
        color: #6c757d;
        line-height: 1.6;
        margin: 1.5rem 0;
    }
    
    /* Custom Checkbox */
    .custom-checkbox {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1.5rem;
        cursor: pointer;
        justify-content: center;
    }
    
    .custom-checkbox input {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #28a745;
    }
    
    .custom-checkbox label {
        color: #6c757d;
        cursor: pointer;
        margin: 0;
        font-size: 0.875rem;
    }
    
    /* Modal Footer */
    .custom-modal-footer {
        padding: 1.5rem;
        text-align: center;
        border-top: 1px solid #e5e7eb;
    }
    
    /* Custom Button */
    .custom-btn {
        background: linear-gradient(135deg, #0B3B3B 0%, #1B5E5E 100%);
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 50px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .custom-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(11, 59, 59, 0.3);
    }
    
    .custom-btn.disabled,
    .custom-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    .maintenance-message {
        color: #6c757d;
        margin: 0;
        font-size: 0.875rem;
    }
    
    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    @keyframes slideUp {
        from {
            transform: translateY(50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    /* Responsive */
    @media (max-width: 640px) {
        .custom-modal-body h2 {
            font-size: 1.25rem;
        }
        
        .custom-modal-body {
            padding: 1.5rem 1rem;
        }
        
        .custom-btn {
            padding: 0.6rem 1.5rem;
            font-size: 0.875rem;
        }
    }
</style>

<!-- Modal HTML -->
<div id="noticeModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal">
        <div class="custom-modal-header">
            <h5 style="color: white;">
                <span>📢</span> Important Announcement
            </h5>
            <button class="custom-modal-close" onclick="closeCustomModal()">&times;</button>
        </div>
        
        <div class="custom-modal-body">
            <h2><?= htmlspecialchars($settings['notice_title'] ?? 'Welcome to Our Website!') ?></h2>
            <?php if (!empty($settings['notice_date'])): ?>
                <div class="notice-date">
                    Last Updated on <?= htmlspecialchars($settings['notice_date']) ?>
                </div>
            <?php endif; ?>
            <div class="notice-message">
                <?= nl2br(htmlspecialchars($settings['notice_message'] ?? 'We are currently upgrading some features to serve you better. Everything is working normally. Thank you for your support!')) ?>
            </div>
            
            <div class="custom-checkbox">
                <input type="checkbox" id="dontShowAgain">
                <label for="dontShowAgain">Don't show this message again</label>
            </div>
        </div>
        
        <div class="custom-modal-footer">
            <?php if (isset($settings['notice_enabled']) && $settings['notice_enabled']): ?>
                <button class="custom-btn" id="continueBtn">
                    <?= htmlspecialchars($settings['notice_button_text'] ?? 'Continue') ?>
                </button>
            <?php else: ?>
                <p class="maintenance-message">Site under maintenance</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Show modal function
    function showCustomModal() {
        const modal = document.getElementById('noticeModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden'; // Prevent scrolling
        }
    }
    
    // Close modal function
    function closeCustomModal() {
        const modal = document.getElementById('noticeModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = ''; // Restore scrolling
        }
    }
    
    // Handle continue button click
    function handleContinue() {
        const dontShowAgain = document.getElementById('dontShowAgain');
        if (dontShowAgain && dontShowAgain.checked) {
            // Create form to submit preference
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'dont_show_again';
            input.value = 'true';
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        } else {
            closeCustomModal();
        }
    }
    
    // Initialize modal on page load
    document.addEventListener("DOMContentLoaded", function() {
        // Check if modal should be shown
        const shouldShow = <?= isset($_SESSION['notice_modal_poup']) && $_SESSION['notice_modal_poup'] === false ? 'false' : 'true' ?>;
        
        if (shouldShow) {
            showCustomModal();
        }
        
        // Attach click event to continue button
        const continueBtn = document.getElementById('continueBtn');
        if (continueBtn) {
            continueBtn.addEventListener('click', handleContinue);
        }
        
        // Close modal when clicking outside
        const modalOverlay = document.getElementById('noticeModal');
        if (modalOverlay) {
            modalOverlay.addEventListener('click', function(e) {
                if (e.target === modalOverlay) {
                    const dontShowAgain = document.getElementById('dontShowAgain');
                    if (dontShowAgain && dontShowAgain.checked) {
                        // If checkbox is checked, submit form
                        handleContinue();
                    } else {
                        closeCustomModal();
                    }
                }
            });
        }
        
        // Handle ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('noticeModal');
                if (modal && modal.style.display === 'flex') {
                    const dontShowAgain = document.getElementById('dontShowAgain');
                    if (dontShowAgain && dontShowAgain.checked) {
                        handleContinue();
                    } else {
                        closeCustomModal();
                    }
                }
            }
        });
    });
</script>