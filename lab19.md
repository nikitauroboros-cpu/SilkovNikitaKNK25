# Лабораторна робота №19

Сілков Нікіта, КН-25.

Тема: інтеграція UI-бібліотек через CDN.

[Завдання](https://surkovkostiantyn.github.io/nmk/web_technology/lab_19_new.html). [Репозиторій](https://github.com/nikitauroboros-cpu/SilkovNikitaKNK25).

## Виконання

Продовжено портфоліо з ЛР18. Замість товарів використано проєкти, замість покупки — навчальну заявку на розробку сайту. Над каталогом розміщено три послуги: лендинг, сайт-візитка та інтернет-магазин. Кнопка слайда обирає послугу й відкриває форму. DTO з попередньої роботи збережено; дані нікуди не надсилаються.

Swiper відповідає за слайдер, Lucide — за SVG-іконки, AOS — за появу секцій та карток, Toastify — за повідомлення. Ініціалізація та резервна поведінка винесені в assets/scripts/uiPlugins.js.

## Підключення CDN

У цьому проєкті головна сторінка — pages/index.html. Кореневий index.html перенаправляє на неї. CSS бібліотек підключено перед власними стилями, JS — перед модулем main.js, який імпортує uiPlugins.js.

```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11.2.10/swiper-bundle.min.css" integrity="sha384-gAPqlBuTCdtVcYt9ocMOYWrnBZ4XSL6q+4eXqwNycOr4iFczhNKtnYhF3NEXJM51" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js@1.12.0/src/toastify.min.css" integrity="sha384-GSJP6bR4yv1SbLGhL+ntxb4LDi6RC5j8eM8OAh5lwPYdvj9cflIWJiFZdAFr2gyP" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/swiper@11.2.10/swiper-bundle.min.js" integrity="sha384-2UI1PfnXFjVMQ7/ZDEF70CR943oH3v6uZrFQGGqJYlvhh4g6z6uVktxYbOlAczav" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js" integrity="sha384-n1AULnKdMJlK1oQCLNDL9qZsDgXtH6jRYFCpBtWFc+a9Yve0KSoMn575rk755NJZ" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/toastify-js@1.12.0/src/toastify.js" integrity="sha384-VwoO4KYHycI5E2Vzjf4m+IY3C8JKnLhRzzVeR7n4Qdx+Qkq0YUC3aiJ6vY0XVlVT" crossorigin="anonymous"></script>
<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" integrity="sha384-ieG+IKD0d/ZPXyCBTMVAbqsQdns8QGJR/e26WMw7M4fkaI/rHcS/YIoi+ah9WGge" crossorigin="anonymous"></script>
```

## Функції

initPromoSlider налаштовує 1, 2 або 3 видимі слайди, стрілки, пагінацію та автопрокрутку. refreshIcons замінює нові позначки на SVG після оновлення DOM. showToast використовує Toastify, а без бібліотеки створює звичайне текстове сповіщення.

### initPromoSlider()

```js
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
```

### refreshIcons()

```js
export function refreshIcons() {
    if (typeof window.lucide?.createIcons !== 'function') return;
    try { window.lucide.createIcons({ attrs: { 'aria-hidden': 'true', focusable: 'false' } }); }
    catch (error) { console.warn('Іконки недоступні:', error.message); }
}
```

### showToast()

```js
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
```

## Перевірка

- На ширині 390 px — один слайд; на 768 px — два; на десктопі — три. Коли всі три картки вміщуються, прокручування не потрібне.
- Фільтр PHP залишив один відповідний проєкт; нова картка отримала SVG-іконку й з’явилася після прокручування. Скидання відновило дві картки.
- Світла й темна теми працюють. Іконки успадковують колір тексту.
- Вибір лендингу відкрив форму з позначеною послугою. Після введення тестових контактів сформовано DTO на 100 навчальних одиниць і показано повідомлення про успіх.
- У Safari Web Inspector усі сім CDN-файлів мають статус 200; повторне завантаження використовує кеш. Скриншот наведено нижче.
- Відмову бібліотек перевірено на тимчасовій копії сторінки без усіх зовнішніх CSS/JS-підключень. Каталог завантажився, проєкт додався до обраного, з’явилося резервне повідомлення. Неперехоплених помилок у журналі не було. Це перевірка відсутності CDN, а не блокування домену засобами DevTools. Тимчасову сторінку вилучено.

### Світла тема

![Світла тема](lab19-images/light.png)

### Темна тема

![Темна тема](lab19-images/dark.png)

### Заявка та сповіщення

![Toast після формування заявки](lab19-images/toast.png)

### Завантаження CDN

![Network зі статусами](lab19-images/network.png)

### Без зовнішніх бібліотек

![Резервне повідомлення та каталог](lab19-images/fallback.png)

## Додаткові завдання

Для всіх CDN-файлів зафіксовано точні версії, додано SHA-384 integrity та crossorigin="anonymous". Хеші розраховано за фактичним вмістом файлів. Успішна ініціалізація бібліотек у браузері підтверджує проходження SRI-перевірки.

Кнопки слайдів пов’язані з формою через data-service-id. Перед вибором перевіряється існування послуги в SERVICES. Копіювання DTO також показує toast.

Враховано prefers-reduced-motion: автопрокрутка й анімації не вмикаються, якщо користувач просить зменшити рух. Передбачено ручну паузу; фокус усередині слайдера зупиняє автопрокрутку.

```js
autoplay: reducedMotion.matches ? false : {
    delay: 5000,
    disableOnInteraction: true,
    pauseOnMouseEnter: true
}
```

## Контрольні запитання

1. **Що таке CDN?** Це мережа серверів для доставки файлів. Підключення просте, а файли можуть надходити з близького вузла. Ризики: недоступність сервісу, стороння залежність і зміна файлів. Локальні копії дають більше контролю та не залежать від публічного CDN.
2. **Навіщо фіксувати версію?** Щоб оновлення бібліотеки не змінило поведінку сайту без перевірки. Точна версія надійніша за latest або лише номер основної версії.
3. **Для чого integrity і crossorigin?** Integrity містить очікуваний хеш: браузер не виконує файл, якщо вміст відрізняється. Anonymous задає CORS-запит без облікових даних до стороннього домену; сервер має дозволяти CORS для перевірки стороннього ресурсу.
4. **Чому важливий порядок?** Власні стилі після бібліотечних можуть перевизначати їх за однакової специфічності. Бібліотеки мають завантажитися до коду, який звертається до їхніх API.
5. **Навіщо повторна ініціалізація після innerHTML?** Створюються нові елементи, яких бібліотеки ще не обробляли. Lucide створює SVG для нових позначок, AOS.refreshHard оновлює список елементів, а refresh перераховує позиції.
6. **Навіщо перевіряти window.Swiper та інші API?** Якщо файл не завантажився, прямий виклик зупинить виконання. Перевірка дозволяє зберегти основну функціональність: каталог, форму та вибір проєктів.
7. **Коли CDN, а коли npm?** CDN зручний для невеликих навчальних сторінок і прототипів. Npm зі збирачем доцільний для більших застосунків, керування залежностями, оптимізації обсягу коду та відтворюваних збірок.
