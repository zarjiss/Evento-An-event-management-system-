document.addEventListener('DOMContentLoaded', () => {
    // Mobile navbar toggle
    const toggle = document.getElementById('navToggle');
    const links = document.getElementById('navLinks');
    if (toggle && links) {
        toggle.addEventListener('click', () => links.classList.toggle('open'));
    }

    // Hero Carousel
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.hero-dot');
    if (slides.length > 1) {
        let idx = 0;
        const showSlide = (n) => {
            slides.forEach((s, i) => s.classList.toggle('active', i === n));
            dots.forEach((d, i) => d.classList.toggle('active', i === n));
            idx = n;
        };
        dots.forEach((d, i) => d.addEventListener('click', () => showSlide(i)));
        setInterval(() => showSlide((idx + 1) % slides.length), 5500);
    }

    // AJAX Newsletter Subscription
    const nlForm = document.getElementById('newsletterForm');
    if (nlForm) {
        nlForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const emailInput = document.getElementById('newsletterEmail');
            const msgEl = document.getElementById('newsletterMsg');
            const endpoint = nlForm.dataset.endpoint || 'api_newsletter.php';
            const fd = new FormData();
            fd.append('email', emailInput.value.trim());
            try {
                const res = await fetch(endpoint, { method: 'POST', body: fd });
                const data = await res.json();
                msgEl.textContent = data.message;
                msgEl.style.color = data.ok ? '#86efac' : '#fca5a5';
                if (data.ok) emailInput.value = '';
            } catch (err) {
                msgEl.textContent = 'Subscription request failed. Please try again.';
                msgEl.style.color = '#fca5a5';
            }
        });
    }

    // Auto-dismiss flash banner after 6s
    const flash = document.getElementById('flashBanner');
    if (flash) {
        setTimeout(() => { flash.style.opacity = '0'; setTimeout(() => flash.remove(), 400); }, 6000);
    }
});
