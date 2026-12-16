

const signupForm = document.getElementById('signupForm');
const fullname = document.getElementById('fullname');
const email = document.getElementById('email');
const password = document.getElementById('password');
const showPasswordButton = document.getElementById('showPassword');
const confirmPassword = document.getElementById('confirmPassword');
const showConfirmButton = document.getElementById('showConfirmPassword');
const passwordError = document.getElementById('passwordError');
const signupButton = document.getElementById('signupButton');
const signupStatus = document.getElementById('signupStatus');
const signupToast = document.getElementById('signupToast');

const SIGNUP_ENDPOINT = 'api/signup.php';
const IS_HTTP_PAGE = window.location.protocol === 'http:' || window.location.protocol === 'https:';

/* Read the API response and explain clearly if it is not JSON */
function readApiResponse(response) {
    const contentType = response.headers.get('content-type') || '';

    if (contentType.indexOf('application/json') === -1) {
        return response.text().then(function() {
            return {
                ok: false,
                message: 'The signup server returned HTTP ' + response.status + ' instead of JSON. Open this page through XAMPP Apache at http://localhost/Aquasense/signup.html — not file://, VS Code Live Server, or an editor preview.'
            };
        });
    }

    return response.json();
}

/* Show a message under the button */
function showSignupStatus(message, isError) {
    signupStatus.textContent = message;
    signupStatus.className = 'signup-status show ' + (isError ? 'err' : 'ok');
}

/* Clear the status while the user is typing again */
function clearSignupStatus() {
    signupStatus.className = 'signup-status';
    signupStatus.textContent = '';
}

/* Hide the mismatch message as soon as either password changes */
function clearPasswordMismatch() {
    passwordError.classList.remove('show');
    password.classList.remove('invalid');
    confirmPassword.classList.remove('invalid');
    clearSignupStatus();
}

/* Password masking: the real text is kept in memory and the field only shows
   * characters until its Show button is pressed. Used for both password fields. */
function createPasswordField(input, button) {
    let real = '';
    let visible = false;

    function render(position) {
        input.value = visible ? real : '*'.repeat(real.length);

        const caret = Math.min(
            position === undefined ? input.value.length : position,
            input.value.length
        );
        input.setSelectionRange(caret, caret);

        button.textContent = visible ? 'Hide' : 'Show';
        button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(visible));
    }

    function replace(text, start, end) {
        real = real.slice(0, start) + text + real.slice(end);
        render(start + text.length);
        clearPasswordMismatch();
    }

    /* Typing and deleting update the real text, not the visible asterisks */
    input.addEventListener('beforeinput', function(event) {
        const start = input.selectionStart ?? real.length;
        const end = input.selectionEnd ?? real.length;

        if (event.inputType === 'insertText' && event.data) {
            event.preventDefault();
            replace(event.data, start, end);
            return;
        }

        if (event.inputType === 'deleteContentBackward') {
            event.preventDefault();
            if (start !== end) {
                real = real.slice(0, start) + real.slice(end);
                render(start);
            } else if (start > 0) {
                real = real.slice(0, start - 1) + real.slice(start);
                render(start - 1);
            }
            clearPasswordMismatch();
            return;
        }

        if (event.inputType === 'deleteContentForward') {
            event.preventDefault();
            if (start !== end) {
                real = real.slice(0, start) + real.slice(end);
                render(start);
            } else if (start < real.length) {
                real = real.slice(0, start) + real.slice(start + 1);
                render(start);
            }
            clearPasswordMismatch();
        }
    });

    input.addEventListener('paste', function(event) {
        event.preventDefault();
        const pasted = (event.clipboardData || window.clipboardData).getData('text');
        const start = input.selectionStart ?? real.length;
        const end = input.selectionEnd ?? real.length;
        replace(pasted, start, end);
    });

    button.addEventListener('click', function() {
        visible = !visible;
        render();
    });

    return {
        get value() { return real; }
    };
}

const passwordField = createPasswordField(password, showPasswordButton);
const confirmField = createPasswordField(confirmPassword, showConfirmButton);

signupForm.addEventListener('submit', function(event) {

    event.preventDefault();
    clearSignupStatus();

    clearPasswordMismatch();

    /* Frontend check: compare the real passwords, not the * characters */
    if (passwordField.value !== confirmField.value) {
        passwordError.classList.add('show');
        password.classList.add('invalid');
        confirmPassword.classList.add('invalid');
        confirmPassword.focus();
        return;
    }

    /* A file:// or preview page cannot call PHP. It must be opened through Apache. */
    if (!IS_HTTP_PAGE) {
        showSignupStatus('Open this page at http://localhost/Aquasense/signup.html — double-clicking the file cannot call PHP.', true);
        return;
    }

    /* Send the account to PHP; PHP hashes the password and inserts into MySQL */
    signupButton.disabled = true;
    signupButton.textContent = 'CREATING ACCOUNT…';

    fetch(SIGNUP_ENDPOINT, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            fullname: fullname.value.trim(),
            email: email.value.trim(),
            role: 'user',
            password: passwordField.value,
            confirmPassword: confirmField.value
        })
    })
    .then(readApiResponse)
    .then(function(result) {
        if (!result.ok) {
            showSignupStatus(result.message || 'Signup failed.', true);
            signupButton.disabled = false;
            signupButton.textContent = 'SIGN UP';
            return;
        }

        /* Show the success notification before moving to the login page */
        showSignupStatus('Signup successful! Redirecting to login…', false);
        signupButton.textContent = 'ACCOUNT CREATED';
        signupToast.classList.add('show');

        window.setTimeout(function() {
            window.location.href = 'login.html';
        }, 2000);
    })
    .catch(function() {
        showSignupStatus('Could not reach api/signup.php. Start Apache in XAMPP and open the page at http://localhost/Aquasense/signup.html.', true);
        signupButton.disabled = false;
        signupButton.textContent = 'SIGN UP';
    });

});
