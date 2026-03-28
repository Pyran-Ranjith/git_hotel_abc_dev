<?php
/**
 * Reusable WhatsApp Floating Button Component
 * 
 * Usage Examples:
 * 1. Default (with preset number): <?php include 'includes/whatsapp_button.php'; ?>
 * 2. Custom number: <?php include 'includes/whatsapp_button.php'; $whatsapp_number = '94771234567'; ?>
 * 3. With custom text: <?php 
 *      $whatsapp_number = '94786105117';
 *      $whatsapp_text = 'Need Help?';
 *      include 'includes/whatsapp_button.php'; 
 *    ?>
 */

// Default values
$whatsapp_number = isset($whatsapp_number) ? $whatsapp_number : '94786105117';
$whatsapp_text = isset($whatsapp_text) ? $whatsapp_text : 'Chat with Us';
$whatsapp_position_bottom = isset($whatsapp_position_bottom) ? $whatsapp_position_bottom : '128px';
$whatsapp_position_right = isset($whatsapp_position_right) ? $whatsapp_position_right : '24px';
$whatsapp_show_backtotop = isset($whatsapp_show_backtotop) ? $whatsapp_show_backtotop : true;

// Remove any non-numeric characters from number
$whatsapp_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
?>

<style>
    /* WhatsApp Button Styles */
    .whatsapp-float {
        position: fixed;
        bottom: <?php echo $whatsapp_position_bottom; ?>;
        right: <?php echo $whatsapp_position_right; ?>;
        z-index: 50;
        background-color: #25D366;
        color: white;
        padding: 16px;
        border-radius: 9999px;
        box-shadow: 0 4px 20px -2px rgba(212, 175, 55, 0.25);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        overflow: hidden;
        border: 2px solid white;
        text-decoration: none;
        font-family: inherit;
        cursor: pointer;
    }
    
    .whatsapp-float:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 25px rgba(212, 175, 55, 0.5);
    }
    
    .whatsapp-icon {
        width: 24px;
        height: 24px;
        filter: brightness(0) invert(1);
    }
    
    .whatsapp-text {
        max-width: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: all 0.5s ease-in-out;
        font-weight: bold;
        font-size: 14px;
    }
    
    .whatsapp-float:hover .whatsapp-text {
        max-width: 200px;
    }
    
    /* Back to Top Button Styles */
    .backtotop-float {
        position: fixed;
        bottom: 24px;
        right: <?php echo $whatsapp_position_right; ?>;
        z-index: 50;
        background-color: #eab308;
        color: white;
        padding: 16px;
        border-radius: 9999px;
        box-shadow: 0 4px 20px -2px rgba(212, 175, 55, 0.25);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        overflow: hidden;
        border: 2px solid white;
        text-decoration: none;
        cursor: pointer;
    }
    
    .backtotop-float:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 25px rgba(212, 175, 55, 0.5);
    }
    
    .backtotop-text {
        max-width: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: all 0.5s ease-in-out;
        font-weight: bold;
        font-size: 14px;
    }
    
    .backtotop-float:hover .backtotop-text {
        max-width: 120px;
    }
    
    .backtotop-icon {
        width: 24px;
        height: 24px;
        stroke: currentColor;
        stroke-width: 2;
        fill: none;
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .whatsapp-float {
            bottom: 100px;
            right: 20px;
            padding: 14px;
        }
        .backtotop-float {
            bottom: 20px;
            right: 20px;
            padding: 14px;
        }
        .whatsapp-icon, .backtotop-icon {
            width: 20px;
            height: 20px;
        }
        .whatsapp-text, .backtotop-text {
            font-size: 12px;
        }
    }
    
    /* Hide back to top initially (will show on scroll via JS) */
    .backtotop-float {
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }
    
    .backtotop-float.visible {
        opacity: 1;
        visibility: visible;
    }
</style>

<!-- WhatsApp Button -->
<a href="https://wa.me/<?php echo $whatsapp_number; ?>" 
   target="_blank"
   rel="noopener noreferrer"
   class="whatsapp-float">
   
   <!-- WhatsApp Icon (SVG) -->
   <svg xmlns="http://www.w3.org/2000/svg" 
        viewBox="0 0 24 24" 
        fill="currentColor"
        class="whatsapp-icon">
        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.449l-6.305 1.655zm6.972-3.807l.363.225c1.652 1.045 3.6 1.619 5.617 1.62 5.525 0 10.02-4.495 10.021-10.018.001-2.679-1.041-5.197-2.934-7.09-1.893-1.893-4.409-2.937-7.09-2.938-5.523 0-10.018 4.495-10.019 10.018 0 1.868.526 3.698 1.516 5.297l.262.424-.997 3.641 3.761-.979z"/>
        <path d="M17.922 14.761c-.18-.151-.964-.476-1.747-.757-.78-.281-1.426-.459-1.584-.281-.221.299-.867 1.014-1.035 1.215-.167.201-.291.231-.531.091-.441-.255-1.791-.66-2.957-1.822-1.149-1.149-1.586-2.118-1.709-2.481-.1-.301.027-.443.135-.592.122-.168.271-.38.406-.587.135-.207.18-.355.271-.592.09-.237.045-.444-.023-.622-.067-.179-.531-1.279-.735-1.743-.2-.458-.408-.399-.561-.407-.145-.008-.313-.009-.481-.009-.228 0-.599.086-.912.426-.313.34-1.194 1.168-1.194 2.848 0 1.68 1.223 3.304 1.394 3.533.171.229 2.406 3.67 5.831 5.147.814.351 1.449.562 1.945.718.817.274 1.561.236 2.149.144.656-.104 2.022-.827 2.307-1.625.285-.798.285-1.482.2-1.624-.086-.143-.318-.229-.66-.396z"/>
   </svg>
   
   <span class="whatsapp-text">
        <?php echo htmlspecialchars($whatsapp_text); ?>
   </span>
</a>

<?php if ($whatsapp_show_backtotop): ?>
<!-- Back to Top Button -->
<a href="#" 
   id="backToTopBtn"
   class="backtotop-float">
   
   <!-- Up Arrow Icon -->
   <svg xmlns="http://www.w3.org/2000/svg" 
        fill="none" 
        viewBox="0 0 24 24" 
        stroke="currentColor" 
        class="backtotop-icon">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
   </svg>
   
   <span class="backtotop-text">
        Back to Top
   </span>
</a>

<script>
    // Show/hide back to top button based on scroll position
    (function() {
        var backToTopBtn = document.getElementById('backToTopBtn');
        if (!backToTopBtn) return;
        
        // Check scroll position and toggle visibility
        function toggleBackToTop() {
            if (window.pageYOffset > 300) {
                backToTopBtn.classList.add('visible');
            } else {
                backToTopBtn.classList.remove('visible');
            }
        }
        
        // Smooth scroll to top
        backToTopBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // Listen for scroll events
        window.addEventListener('scroll', toggleBackToTop);
        window.addEventListener('load', toggleBackToTop);
        
        // Initial check
        toggleBackToTop();
    })();
</script>
<?php endif; ?>