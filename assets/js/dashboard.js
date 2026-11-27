document.addEventListener('DOMContentLoaded', () => {
    // Live image banner preview on Add/Edit Event forms
    const fileInput = document.getElementById('eventImageInput');
    const previewImg = document.getElementById('bannerPreview');
    if (fileInput && previewImg) {
        fileInput.addEventListener('change', () => {
            const file = fileInput.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                previewImg.src = reader.result;
                previewImg.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

    // Live table search filter
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.toLowerCase().trim();
            document.querySelectorAll('table.data-table tbody tr').forEach((tr) => {
                tr.style.display = tr.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    }
});
