
/* =========================================
   FORT WORTH, TEXAS AIRBNB ANALYTICS SYSTEM
   LOGIN JAVASCRIPT
   ========================================= */


/* =========================================
   1. SHOW AND HIDE PASSWORD
   ========================================= */

   var passwordInput = document.getElementById("password");
   var togglePassword = document.getElementById("togglePassword");
   
   if (passwordInput && togglePassword) {
   
       togglePassword.addEventListener("click", function () {
   
           if (passwordInput.type === "password") {
   
               // Show password
               passwordInput.type = "text";
   
               togglePassword.textContent = "Hide";
               togglePassword.setAttribute("aria-label", "Hide password");
               togglePassword.setAttribute("aria-pressed", "true");
   
           } else {
   
               // Hide password
               passwordInput.type = "password";
   
               togglePassword.textContent = "Show";
               togglePassword.setAttribute("aria-label", "Show password");
               togglePassword.setAttribute("aria-pressed", "false");
   
           }
   
       });
   
   }
   
   
   /* =========================================
      2. LOGIN FORM SUBMISSION
      ========================================= */
   
   var loginForm = document.getElementById("loginForm");
   var loginButton = document.getElementById("loginButton");
   
   
   if (loginForm && loginButton) {
   
       loginForm.addEventListener("submit", function () {
   
           // Prevent repeated clicks during submission
           loginButton.disabled = true;
   
           // Change button text
           var buttonText = loginButton.querySelector(".button_text");
   
           if (buttonText) {
               buttonText.textContent = "Signing In...";
           }
   
       });
   
   }

   var loader = document.getElementById('loader');
    var links = document.querySelectorAll('xnav a');
    for (var i = 0; i < links.length; i++) {
        links[i].addEventListener('click', function (e) {
            var href = this.getAttribute('href');
            if (href && href !== '#') {      // ignore placeholder links
                loader.classList.add('show');
            }
        });
    }
    // Hide the loader when the page is shown (also fixes the browser Back button)
    window.addEventListener('pageshow', function () {
        loader.classList.remove('show');
    });
   