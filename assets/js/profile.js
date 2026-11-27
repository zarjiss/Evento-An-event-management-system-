document.addEventListener('DOMContentLoaded', () => {
    // Card edit mode toggles
    document.querySelectorAll('[data-edit-card]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const cardId = btn.dataset.editCard;
            const form = document.getElementById(cardId);
            if (!form) return;
            const isEditing = !btn.classList.contains('editing');
            btn.classList.toggle('editing', isEditing);
            btn.textContent = isEditing ? 'Cancel' : 'Edit';

            form.querySelectorAll('input:not(.fixed-field), select, textarea').forEach((el) => {
                if (el.type === 'hidden') return;
                if (isEditing) {
                    el.removeAttribute('readonly');
                    el.removeAttribute('disabled');
                } else {
                    if (el.tagName === 'SELECT') el.setAttribute('disabled', 'disabled');
                    else el.setAttribute('readonly', 'readonly');
                }
            });
            const saveRow = form.querySelector('.save-row');
            if (saveRow) saveRow.classList.toggle('visible', isEditing);
        });
    });

    // Enable disabled selects just before form submit so values POST properly
    document.querySelectorAll('.profile-form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('select[disabled]').forEach((s) => s.removeAttribute('disabled'));
        });
    });

    // Instant Profile Photo Upload via AJAX
    const photoInput = document.getElementById('photoFileInput');
    const photoPreview = document.getElementById('profilePhotoPreview');
    const photoStatus = document.getElementById('photoStatus');
    const csrfToken = document.getElementById('profileCsrf')?.value || '';

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                alert('Please select an image smaller than 2 MB.');
                return;
            }
            const reader = new FileReader();
            reader.onload = async () => {
                const base64 = reader.result;
                photoPreview.src = base64;
                if (photoStatus) photoStatus.textContent = 'Saving photo...';
                const fd = new FormData();
                fd.append('action', 'save_photo');
                fd.append('csrf_token', csrfToken);
                fd.append('profile_photo', base64);
                try {
                    const res = await fetch('user_profile.php', { method: 'POST', body: fd });
                    const data = await res.json();
                    if (photoStatus) {
                        photoStatus.textContent = data.message;
                        photoStatus.style.color = data.ok ? '#166534' : '#991b1b';
                    }
                } catch (err) {
                    if (photoStatus) photoStatus.textContent = 'Failed to save photo.';
                }
            };
            reader.readAsDataURL(file);
        });
    }
});
