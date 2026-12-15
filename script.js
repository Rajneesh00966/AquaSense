(function () {
  "use strict";

  /* 1. Form elements used by the script */
  const form = document.getElementById("login-form");
  const emailInput = document.getElementById("email");
  const emailMessage = document.getElementById("email-message");
  const passwordInput = document.getElementById("password");
  const passwordMessage = document.getElementById("password-message");
  const showButton = document.getElementById("show-password");
  const loginButton = document.getElementById("login-button");
  const rememberInput = document.getElementById("remember");
  const forgotButton = document.getElementById("forgot-button");
  const resetBox = document.getElementById("reset-box");
  const resetEmailInput = document.getElementById("reset-email");
  const sendResetButton = document.getElementById("send-reset");
  const statusText = document.getElementById("status");

  /* 2. Demo accounts and where each one should go after login */
  const ACCOUNTS = [
    {
      email: "rajneesh11@gmail.com",
      password: "rajneesh11",
      role: "user",
      sessionKey: "aquasense-user",
      landingPage: "user-landing.html",
      successMessage: "User login successful. Opening your landing page…"
    },
    {
      email: "admin@gmail.com",
      password: "admin11",
      role: "admin",
      sessionKey: "aquasense-admin",
      landingPage: "admin-landing.html",
      successMessage: "Admin login successful. Opening the admin page…"
    }
  ];

  const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  /* 3. Password state
     The typed value is stored here; the visible input only shows * characters. */
  let realPassword = "";
  let showPassword = false;

  /* 4. Helpers for messages and validation */
  function setStatus(text, isError) {
    statusText.textContent = text;
    statusText.classList.toggle("error", Boolean(isError));
  }

  function setFieldState(input, messageElement, isValid, message) {
    input.classList.toggle("invalid", !isValid);
    messageElement.textContent = isValid ? "" : message;
    return isValid;
  }

  function validateEmail() {
    return setFieldState(
      emailInput,
      emailMessage,
      EMAIL_PATTERN.test(emailInput.value.trim()),
      "Enter a valid email like name@example.com."
    );
  }

  function validatePasswordLength() {
    return setFieldState(
      passwordInput,
      passwordMessage,
      realPassword.length >= 6,
      "Use at least 6 characters."
    );
  }

  function shakeForm() {
    form.classList.remove("shake");
    void form.offsetWidth; // restart the animation
    form.classList.add("shake");
  }

  /* 5. Password masking
     Render either asterisks or the real text, depending on the Show button. */
  function renderPassword(cursorPosition) {
    passwordInput.value = showPassword ? realPassword : "*".repeat(realPassword.length);

    const position = Math.min(
      cursorPosition === undefined ? passwordInput.value.length : cursorPosition,
      passwordInput.value.length
    );
    passwordInput.setSelectionRange(position, position);

    showButton.textContent = showPassword ? "Hide" : "Show";
    showButton.setAttribute("aria-label", showPassword ? "Hide password" : "Show password");
    showButton.setAttribute("aria-pressed", String(showPassword));

    if (passwordInput.classList.contains("invalid")) {
      validatePasswordLength();
    }
  }

  function replacePasswordText(text, start, end) {
    realPassword = realPassword.slice(0, start) + text + realPassword.slice(end);
    renderPassword(start + text.length);
  }

  /* Handle typing, deleting and pasting while keeping the real password separate */
  passwordInput.addEventListener("beforeinput", function (event) {
    const start = passwordInput.selectionStart ?? realPassword.length;
    const end = passwordInput.selectionEnd ?? realPassword.length;

    if (event.inputType === "insertText" && event.data) {
      event.preventDefault();
      replacePasswordText(event.data, start, end);
      return;
    }

    if (event.inputType === "deleteContentBackward") {
      event.preventDefault();
      if (start !== end) {
        realPassword = realPassword.slice(0, start) + realPassword.slice(end);
        renderPassword(start);
      } else if (start > 0) {
        realPassword = realPassword.slice(0, start - 1) + realPassword.slice(start);
        renderPassword(start - 1);
      }
      return;
    }

    if (event.inputType === "deleteContentForward") {
      event.preventDefault();
      if (start !== end) {
        realPassword = realPassword.slice(0, start) + realPassword.slice(end);
        renderPassword(start);
      } else if (start < realPassword.length) {
        realPassword = realPassword.slice(0, start) + realPassword.slice(start + 1);
        renderPassword(start);
      }
    }
  });

  passwordInput.addEventListener("paste", function (event) {
    event.preventDefault();
    const pasted = (event.clipboardData || window.clipboardData).getData("text");
    const start = passwordInput.selectionStart ?? realPassword.length;
    const end = passwordInput.selectionEnd ?? realPassword.length;
    replacePasswordText(pasted, start, end);
  });

  /* 6. Show / Hide button */
  showButton.addEventListener("click", function () {
    showPassword = !showPassword;
    renderPassword();
    passwordInput.focus();
  });

  /* 7. Live validation after the first error */
  emailInput.addEventListener("input", function () {
    if (emailInput.classList.contains("invalid")) validateEmail();
  });

  /* 8. Forgot-password panel */
  forgotButton.addEventListener("click", function () {
    const isOpen = !resetBox.classList.contains("open");
    resetBox.classList.toggle("open", isOpen);
    forgotButton.setAttribute("aria-expanded", String(isOpen));

    if (isOpen) {
      resetEmailInput.value = emailInput.value;
      resetEmailInput.focus();
    }
  });

  sendResetButton.addEventListener("click", function () {
    const email = resetEmailInput.value.trim();
    if (!EMAIL_PATTERN.test(email)) {
      setStatus("Enter a valid email to get a reset link.", true);
      return;
    }
    setStatus("Reset link sent to " + email + ".", false);
  });

  /* 9. Remember the email on this device, if the browser allows it */
  try {
    const savedEmail = localStorage.getItem("aquasense-email");
    if (savedEmail) emailInput.value = savedEmail;
  } catch (error) {
    /* Storage can be disabled; the form still works without it. */
  }

  /* 10. Login and routing
     Each account goes to its own page:
     - rajneesh11@gmail.com -> user-landing.html
     - admin@gmail.com      -> admin-landing.html */
  form.addEventListener("submit", function (event) {
    event.preventDefault();
    setStatus("", false);

    const emailIsValid = validateEmail();
    const passwordIsValid = validatePasswordLength();

    if (!emailIsValid || !passwordIsValid) {
      shakeForm();
      (emailIsValid ? passwordInput : emailInput).focus();
      return;
    }

    const email = emailInput.value.trim();
    const account = ACCOUNTS.find(function (item) {
      return item.email === email && item.password === realPassword;
    });

    if (!account) {
      setStatus("Email or password is incorrect.", true);
      shakeForm();
      emailInput.focus();
      return;
    }

    /* Save the signed-in session and remember the email if requested */
    try {
      sessionStorage.removeItem("aquasense-user");
      sessionStorage.removeItem("aquasense-admin");
      sessionStorage.setItem(account.sessionKey, account.email);

      if (rememberInput.checked) {
        localStorage.setItem("aquasense-email", email);
      } else {
        localStorage.removeItem("aquasense-email");
      }
    } catch (error) {
      /* Ignore storage errors and continue to the landing page. */
    }

    loginButton.disabled = true;
    loginButton.textContent = "SIGNING IN…";
    setStatus(account.successMessage, false);

    window.setTimeout(function () {
      window.location.href = account.landingPage;
    }, 700);
  });

  /* Start with an empty, masked password field */
  renderPassword();
})();
