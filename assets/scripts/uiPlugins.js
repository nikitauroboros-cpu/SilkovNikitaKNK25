let slider;
let aosReady = false;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
export function refreshIcons() {
    if (typeof window.lucide?.createIcons !== 'function') return;
    try { window.lucide.createIcons({ attrs: { 'aria-hidden': 'true', focusable: 'false' } }); }
    catch (error) { console.warn('Іконки недоступні:', error.message); }
}
export function initPromoSlider() {
    const element = document.querySelector('.service-slider');
    if (!element || typeof window.Swiper !== 'function') return null;
    if (slider) return slider;
    try {
        element.classList.add('slider-ready');
        slider = new window.Swiper(element, {
            slidesPerView: 1, spaceBetween: 20, rewind: true,
            autoplay: reducedMotion.matches ? false : { delay: 5000, disableOnInteraction: true, pauseOnMouseEnter: true },
            pagination: { el: '.service-pagination', clickable: true },
            navigation: { nextEl: '.service-next', prevEl: '.service-prev' },
            breakpoints: { 640: { slidesPerView: 2 }, 1100: { slidesPerView: 3 } },
            a11y: { prevSlideMessage: 'Попередня послуга', nextSlideMessage: 'Наступна послуга', paginationBulletMessage: 'Перейти до слайда {{index}}' }
        });
        element.classList.add('slider-ready');
        const pause = document.getElementById('pauseSlider');
        pause.hidden = reducedMotion.matches;
        pause.addEventListener('click', () => {
            const running = slider.autoplay.running;
            if (running) slider.autoplay.stop(); else slider.autoplay.start();
            pause.textContent = running ? 'Продовжити слайдер' : 'Зупинити слайдер';
        });
        element.addEventListener('focusin', () => {
            slider.autoplay?.stop();
            pause.textContent = 'Продовжити слайдер';
        });
        reducedMotion.addEventListener('change', event => {
            if (event.matches) slider.autoplay?.stop();
            pause.hidden = event.matches;
        });
        return slider;
    } catch (error) {
        console.warn('Слайдер недоступний:', error.message);
        element.classList.remove('slider-ready');
        return null;
    }
}
export function initScrollAnimations() {
    if (reducedMotion.matches || typeof window.AOS?.init !== 'function') return;
    try {
        window.AOS.init({ duration: 450, once: true, offset: 30, disable: () => reducedMotion.matches });
        aosReady = true;
        document.documentElement.classList.add('aos-ready');
    } catch (error) { console.warn('Анімації недоступні:', error.message); }
}
export function refreshScrollAnimations() {
    if (!aosReady || typeof window.AOS?.refreshHard !== 'function') return;
    try { window.AOS.refreshHard(); window.AOS.refresh(); }
    catch (error) { document.documentElement.classList.remove('aos-ready'); console.warn(error.message); }
}
export function showToast(message, type = 'info') {
    const kind = ['success', 'error', 'info'].includes(type) ? type : 'info';
    const status = document.getElementById('toastStatus');
    status.textContent = String(message);
    if (typeof window.Toastify === 'function') {
        try {
            window.Toastify({ text: String(message), duration: 5000, close: true, gravity: 'top', position: 'right',
                stopOnFocus: true, escapeMarkup: true, className: `notice-${kind}`, ariaLive: 'off' }).showToast();
            return;
        } catch (error) { console.warn('Сповіщення CDN недоступні:', error.message); }
    }
    const notice = document.createElement('div');
    notice.className = `fallback-toast notice-${kind}`;
    const text = document.createElement('span');
    text.textContent = String(message);
    const close = document.createElement('button');
    close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label', 'Закрити сповіщення');
    close.addEventListener('click', () => notice.remove());
    notice.append(text, close);
    document.getElementById('toastFallback').append(notice);
    setTimeout(() => notice.remove(), 7000);
}
