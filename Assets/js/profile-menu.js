/* Shared profile button, dropdown menu and profile editor for both dashboards */
(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const toggle = $('profileToggle');
  const menu = $('profileMenu');
  const modal = $('profileModal');

  if (!toggle || !menu || !modal) return;

  let currentProfile = null;

  function setStatus(message, isError = false) {
    const status = $('profileStatus');
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('error-message', isError);
  }

  function setMenuOpen(open) {
    menu.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close profile menu' : 'Open profile menu');
  }

  function applyProfile(user) {
    if (!user) return;
    currentProfile = user;
    const name = user.full_name || 'Account';
    const role = user.role || '';

    $('profileButtonName').textContent = name;
    $('profileMenuName').textContent = name;
    $('profileMenuEmail').textContent = user.email || '';
    $('profileMenuRole').textContent = role;
    $('profileRole').value = role === 'admin' ? 'Administrator' : 'User';
    sessionStorage.setItem('aquasense-name', name);
    const sessionKey = role === 'admin' ? 'aquasense-admin' : 'aquasense-user';
    if (sessionStorage.getItem(sessionKey)) {
      sessionStorage.setItem(sessionKey, user.email || '');
    }

    const hour = new Date().getHours();
    const part = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    ['#user-greeting', '#adminGreeting'].forEach((selector) => {
      const greeting = document.querySelector(selector);
      if (greeting) greeting.textContent = `${part}, ${name}`;
    });
  }

  async function loadProfile() {
    try {
      const response = await fetch('api/profile.php', { credentials: 'same-origin', cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to load profile.');
      applyProfile(result.user);
    } catch (error) {
      const fallbackName = sessionStorage.getItem('aquasense-name');
      if (fallbackName) {
        $('profileButtonName').textContent = fallbackName;
        $('profileMenuName').textContent = fallbackName;
      }
    }
  }

  function openModal() {
    setMenuOpen(false);
    $('profileFullName').value = currentProfile?.full_name || sessionStorage.getItem('aquasense-name') || '';
    $('profileEmail').value = currentProfile?.email || '';
    ['profileCurrentPassword', 'profileNewPassword', 'profileConfirmPassword'].forEach((id) => {
      $(id).value = '';
    });
    setStatus('');
    modal.classList.add('active');
    $('profileFullName').focus();
  }

  function closeModal() {
    modal.classList.remove('active');
    setStatus('');
  }

  function logOut() {
    sessionStorage.removeItem('aquasense-user');
    sessionStorage.removeItem('aquasense-admin');
    sessionStorage.removeItem('aquasense-name');
    let redirected = false;
    const goLogin = () => { if (!redirected) { redirected = true; window.location.href = 'login.html'; } };
    setTimeout(goLogin, 1500);
    fetch('api/logout.php', { method: 'POST', credentials: 'same-origin' }).then(goLogin, goLogin);
  }

  toggle.addEventListener('click', () => setMenuOpen(menu.hidden));
  $('editProfileBtn')?.addEventListener('click', openModal);
  $('profileMenuLogout')?.addEventListener('click', logOut);
  $('closeProfileModal')?.addEventListener('click', closeModal);
  $('cancelProfileBtn')?.addEventListener('click', closeModal);
  modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.profile-wrap')) setMenuOpen(false);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (modal.classList.contains('active')) closeModal();
    else setMenuOpen(false);
  });

  $('profileForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const fullName = $('profileFullName').value.trim();
    const email = $('profileEmail').value.trim();
    const currentPassword = $('profileCurrentPassword').value;
    const newPassword = $('profileNewPassword').value;
    const confirmPassword = $('profileConfirmPassword').value;
    const changingPassword = currentPassword !== '' || newPassword !== '' || confirmPassword !== '';

    if (changingPassword) {
      if (!currentPassword || !newPassword || !confirmPassword) {
        setStatus('Fill in all three password fields to change your password.', true);
        return;
      }
      if (newPassword.length < 8) {
        setStatus('New password must be at least 8 characters.', true);
        return;
      }
      if (newPassword !== confirmPassword) {
        setStatus('New passwords do not match.', true);
        return;
      }
    }

    const saveButton = $('saveProfileBtn');
    saveButton.disabled = true;
    saveButton.textContent = 'Saving...';
    setStatus('');

    const payload = { full_name: fullName, email };
    if (changingPassword) {
      payload.current_password = currentPassword;
      payload.new_password = newPassword;
      payload.confirm_password = confirmPassword;
    }

    try {
      const response = await fetch('api/profile.php', {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to update profile.');

      applyProfile(result.user);
      ['profileCurrentPassword', 'profileNewPassword', 'profileConfirmPassword'].forEach((id) => {
        $(id).value = '';
      });
      setStatus(result.message || 'Profile updated successfully.');
      window.setTimeout(closeModal, 900);
    } catch (error) {
      setStatus(error.message, true);
    } finally {
      saveButton.disabled = false;
      saveButton.textContent = 'Save Changes';
    }
  });

  loadProfile();
})();
