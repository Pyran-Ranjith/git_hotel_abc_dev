    <!-- Floating Go to Top Button with Always Visible Icon -->
    <style>
      .go-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 999;
        /* background: linear-gradient(135deg, #28a745, #218838); */
        background: linear-gradient(135deg, #d8d8348d, #758821d4);
        color: white;
        padding: 12px 18px;
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        opacity: 0;
        visibility: hidden;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 8px;
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, 0.3);
        cursor: pointer;
        font-family: inherit;
      }

      .go-top.show {
        opacity: 1;
        visibility: visible;
      }

      .go-top:hover {
        transform: scale(1.05);
        background: linear-gradient(135deg, #218838, #1e7e34);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        border-color: white;
        padding: 12px 22px;
      }

      /* Always visible icon */
      .go-top .arrow-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s ease;
        font-size: 18px;
      }

      .go-top:hover .arrow-icon {
        transform: translateY(-3px);
      }

      /* Text that expands on hover */
      .go-top .button-text {
        max-width: 0;
        overflow: hidden;
        transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        white-space: nowrap;
        font-weight: bold;
        font-size: 14px;
        letter-spacing: 0.5px;
        margin: 0;
      }

      .go-top:hover .button-text {
        max-width: 120px;
        margin-left: 5px;
      }

      /* Animation for the button when it appears */
      @keyframes slideInRight {
        from {
          transform: translateX(100px);
          opacity: 0;
        }

        to {
          transform: translateX(0);
          opacity: 1;
        }
      }

      .go-top.show {
        animation: slideInRight 0.5s ease;
      }

      /* Responsive adjustments */
      @media (max-width: 768px) {
        .go-top {
          bottom: 20px;
          right: 20px;
          padding: 10px 16px;
        }

        .go-top .arrow-icon {
          font-size: 16px;
        }

        .go-top:hover {
          padding: 10px 20px;
        }

        .go-top:hover .button-text {
          max-width: 100px;
          font-size: 12px;
        }
      }

      /* Optional: Add a subtle pulse effect when first appears */
      @keyframes pulse {
        0% {
          transform: scale(1);
          box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        50% {
          transform: scale(1.05);
          box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }

        100% {
          transform: scale(1);
          box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
      }

      .go-top.show {
        animation: slideInRight 0.5s ease, pulse 0.5s ease 0.5s;
      }
    </style>
    <!-- Go to Top Button HTML -->
    <a href="#home" class="go-top" id="goTopBtn" aria-label="Go to top">
      <span class="arrow-icon">
        <!-- <i class="fas fa-arrow-up"></i> -->
        <i class="fas fa-angle-double-up"></i>
        <!-- <i class="fas fa-long-arrow-alt-up"></i> -->
        <!-- <i class="fas fa-arrow-circle-up"></i> -->
        <!-- <i class="fas fa-chevron-up"></i> -->

        <!-- <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="18 15 12 9 6 15"></polyline> -->
        </svg>
      </span>
      <span class="button-text">Back to Top</span>
    </a>
    <script>
      // Go to Top functionality with smooth scroll
      document.addEventListener('DOMContentLoaded', function() {
        const goTopBtn = document.getElementById('goTopBtn');

        // Show/hide button based on scroll position
        window.addEventListener('scroll', function() {
          if (window.pageYOffset > 300) {
            goTopBtn.classList.add('show');
          } else {
            goTopBtn.classList.remove('show');
          }
        });

        // Smooth scroll to top when clicked
        goTopBtn.addEventListener('click', function(e) {
          e.preventDefault();
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        });

        // Optional: Add keyboard accessibility
        goTopBtn.addEventListener('keydown', function(e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            window.scrollTo({
              top: 0,
              behavior: 'smooth'
            });
          }
        });
      });
    </script>
