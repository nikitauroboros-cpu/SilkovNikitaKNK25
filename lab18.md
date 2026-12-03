# Лабораторна робота №18

Сілков Нікіта, КН25. 03.12.2026.

## Тема й результат

Поглиблена робота з об’єктами: копіювання, деструктуризація та підготовка даних для бекенда.

Робота продовжує портфоліо з ЛР17. Каталог GitHub-проєктів збережено. Замість покупки товарів створюється заявка на лендинг, сайт-візитку або інтернет-магазин. Доставку адаптовано до формату роботи та бажаного терміну. Обрані репозиторії додаються як приклади у reference_projects. Ця адаптація змінює предметні поля прикладу TechShop, але зберігає роботу з об’єктами та DTO.

Суми навчальні, в умовних одиницях; оплата не виконується. Відповідь сервера імітується. Після успішної імітації очищаються вибрані послуги й чернетка; улюблені проєкти залишаються. JSON показано через textContent, його можна скопіювати. Використано ES-модулі, як у попередньому проєкті: main.js імпортує assets/scripts/orderService.js.

## Запуск і перевірка

У корені репозиторію запустити `python3 -m http.server 8118`, відкрити `http://127.0.0.1:8118/pages/index.html`. Кнопка «Замовити сайт» або «Обране» відкриває форму.

1. Заповнити ім’я й прізвище, український телефон та email; обрати дві послуги.
2. Ввести ` sale10 `, лишити опис порожнім, сформувати заявку. Для лендингу та магазину: 400 − 40 = 360 умовних одиниць.
3. Перевірити snake_case, відсутність порожнього comment, нормалізацію імені, пошти та промокоду.
4. У консолі виконати `lab18.runCopyExperiment()`.
5. Після формування перевірити `Object.isFrozen(lab18.orderDTO.customer)` і `Object.isFrozen(lab18.orderDTO.items[0])`. Спроба змінити quantity не змінює значення; у strict mode виникає TypeError.
6. Перезавантажити незавершену форму: поля та вибрані послуги відновлюються із sessionStorage.

## Фрагменти коду

### Конвертація ключів і deepFreeze

```js
export function deepFreeze(value, seen = new WeakSet()) {
    if (!value || typeof value !== 'object' || seen.has(value)) return value;
    seen.add(value);
    Object.values(value).forEach(child => deepFreeze(child, seen));
    return Object.freeze(value);
}
export const toSnakeCase = key => key.replace(/([a-z0-9])([A-Z])/g, '$1_$2').toLowerCase();
export const toCamelCase = key => key.replace(/_([a-z])/g, (_, letter) => letter.toUpperCase());
function convertKeys(value, convert) {
    if (Array.isArray(value)) return value.map(item => convertKeys(item, convert));
    if (value && typeof value === 'object') return Object.fromEntries(Object.entries(value).map(([key, item]) => [convert(key), convertKeys(item, convert)]));
    return value;
}
export const convertKeysToSnakeCase = value => convertKeys(value, toSnakeCase);
export const convertKeysToCamelCase = value => convertKeys(value, toCamelCase);
```

Рекурсія обходить вкладені масиви та об’єкти. WeakSet запобігає зацикленню deepFreeze. Конвертер призначений для звичайних JSON-даних.

### buildOrderDTO

```js
    buildOrderDTO(rawFormData, rawCartItems) {
        const { clientName: name = '', clientPhone: phone = '', clientEmail: email = '', orderPromo: promo = '', workFormat = 'remote', desiredWeeks = '2', paymentType = 'card_online', orderComment = '' } = rawFormData;
        const fullName = text(name);
        const normalizedEmail = text(email).toLowerCase();
        const normalizedPhone = text(phone).replace(/[\s()-]/g, '');
        if (fullName.length < 3 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(normalizedEmail) || !/^\+?380\d{9}$/.test(normalizedPhone)) throw new Error('Перевірте ім’я, телефон та електронну пошту.');
        if (!this.allowedPaymentMethods.includes(paymentType)) throw new Error('Невідомий спосіб оплати.');
        if (!['remote', 'hybrid'].includes(workFormat)) throw new Error('Оберіть формат роботи.');
        const weeks = Number(desiredWeeks);
        if (!Number.isSafeInteger(weeks) || weeks < 1 || weeks > 52) throw new Error('Термін має бути від 1 до 52 тижнів.');
        if (!Array.isArray(rawCartItems) || !rawCartItems.length) throw new Error('Оберіть хоча б одну послугу.');
        const items = structuredClone(rawCartItems).map(({ id, quantity = 1 }) => {
            const service = SERVICES.find(item => item.id === id);
            if (!service || !Number.isSafeInteger(quantity) || quantity < 1 || quantity > 20) throw new Error('Некоректна послуга або кількість.');
            return { serviceId: id, title: service.title, quantity, clientUnitCost: service.price, lineTotal: service.price * quantity };
        });
        const promoCode = text(promo).toUpperCase();
        const subtotal = items.reduce((sum, item) => sum + item.lineTotal, 0);
        const discount = promoCode === 'SALE10' ? subtotal * 0.1 : 0;
        return deepFreeze(convertKeysToSnakeCase(withoutNulls({
            requestType: 'portfolio_service_inquiry', customer: { fullName, phone: normalizedPhone, email: normalizedEmail },
            projectDetails: { workFormat, desiredWeeks: weeks, comment: text(orderComment) || null },
            paymentType, promoCode: promoCode || null, items, currency: this.currency,
            pricingMode: 'educational_example_not_service_price', subtotal, discount, totalToPay: subtotal - discount,
            createdAt: new Date().toISOString()
        })));
    }
```

Вхідний масив клонується. Деструктуризація задає аліаси та початкові значення. Сервіс перевіряє метод оплати за замороженим списком, числові поля, контакти та послуги. Ціни беруться з навчального довідника. Object.entries/fromEntries прибирають null, після чого ключі перетворюються та результат рекурсивно заморожується. Реальний сервер у майбутньому повинен самостійно перевіряти дані й розраховувати вартість.

### Обробник форми

```js
orderForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const customer = normalizeRequestData(new FormData(orderForm));
    const errors = getRequestErrors(customer);
    showRequestErrors(errors);
    if (Object.keys(errors).length) {
        document.getElementById(Object.keys(errors)[0]).focus();
        return;
    }
    try {
        const rawItems = selectedServices();
        const dto = orderService.buildOrderDTO(Object.fromEntries(new FormData(orderForm)), rawItems);
        lastDTO = deepFreeze({ ...dto, reference_projects: selectedProjects.map(({ id, title, url }) => ({ id, title, url })) });
        console.log('DTO', lastDTO);
        console.log('Payload', orderService.prepareRequestPayload(lastDTO));
        const response = orderService.parseServerResponse({ success: true, data: { order_id: `DEMO-${Date.now()}` } });
        if (!response.success) throw new Error(response.error);
        document.getElementById('dtoPreviewOutput').textContent = JSON.stringify(lastDTO, null, 2);
        document.getElementById('dtoPreview').open = true;
        document.getElementById('copyDTO').disabled = false;
        document.getElementById('dtoStatus').textContent = response.confirmationMessage;
        orderForm.reset();
        removeStoredItem('sessionStorage', DRAFT_STORAGE_KEY);
        updateRequestSummary();
    } catch (error) {
        document.getElementById('orderError').textContent = error.message;
    }
});
```

## Скриншоти

Експеримент у консолі Safari: поверхневі копії мають спільне вкладене посилання; JSON втрачає Date та undefined; structuredClone зберігає їх і розділяє вкладені об’єкти.

![Копіювання](lab18-images/copy-experiment.png)

Попередній перегляд і копіювання JSON у вузькому вікні браузера:

![DTO](lab18-images/dto.png)

Перевірка вкладених полів DTO, створеного сервісом у консолі: root/customer/items/item — true, quantity після спроби зміни — 1.

![Заморожування](lab18-images/freeze.png)

## Виконані перевірки

Автоматично перевірено незмінність вхідного масиву, підсумок і SALE10, нормалізацію, видалення null, заморожування вкладеної позиції, неправильні контакти/метод оплати/термін, порожній список, некоректний JSON та відповіді без order_id. У браузері перевірено формування заявки, копіювання, відновлення чернетки з вибраною послугою, завантаження каталогу, другу сторінку та повернення кнопкою Назад. Файли JavaScript пройшли синтаксичну перевірку.

## Додаткові функції

Реалізовано convertKeysToCamelCase, sanitizeProductForCart (Rest без description і rating), diffObjects та кнопку копіювання JSON. diffObjects порівнює верхній рівень через Object.is; видалені ключі та глибокі відмінності не обчислює.

```js
const { convertKeysToCamelCase, diffObjects } = await import('../assets/scripts/orderService.js');
convertKeysToCamelCase({ order_id: 'DEMO-1' }); // { orderId: 'DEMO-1' }
diffObjects({ theme: 'light' }, { theme: 'dark' }); // { theme: 'dark' }
```

## Контрольні запитання

1. **Stack і Heap, порівняння об’єктів.** Стек описує виклики функцій та їхній контекст, купа — пам’ять об’єктів. Це спрощена модель: конкретне розміщення визначає рушій. === порівнює ідентичність об’єктів, тому два окремі об’єкти з однаковими полями не рівні.
2. **const, freeze, deepFreeze.** const забороняє переприсвоїти змінну, але не змінювати її об’єкт. Object.freeze захищає один рівень; deepFreeze обходить і заморожує вкладені об’єкти. Для Map/Set або внутрішнього стану Date простого freeze недостатньо; DTO тут містить звичайні JSON-дані.
3. **Поверхнева чи глибока копія.** Spread і Object.assign достатні для плоских даних або коли спільні вкладені посилання навмисні. Для незалежного редагування вкладених даних потрібне глибоке клонування.
4. **JSON і structuredClone.** JSON перетворює Date на рядок, пропускає undefined у властивостях, не підтримує цикли та BigInt. structuredClone підтримує цикли, Date, Map, Set, undefined, але не функції та DOM-вузли; прототипи власних класів не зберігаються як повноцінні екземпляри.
5. **entries/fromEntries з map/filter.** entries створює пари ключ–значення, filter відкидає непотрібні поля, map перетворює їх, fromEntries збирає новий об’єкт без редагування оригіналу.
6. **Options Object.** Параметри передаються одним об’єктом з іменованими полями. Деструктуризація робить їх читабельними, а = {} дозволяє виклик без аргументу. Значення за замовчуванням застосовується до undefined, не до null.
7. **DTO.** Це об’єкт для обміну між частинами системи. Він містить тільки потрібні дані, узгоджені типи й назви ключів. Зображення та описи карток не потрібні для створення заявки; snake_case є домовленістю контракту API, а не обов’язковою вимогою JSON.
8. **hasOwn, ?. і ??.** hasOwn перевіряє власний ключ, не успадкований із прототипу. ?. зупиняє читання через null/undefined, ?? задає запасне значення лише для null/undefined і зберігає коректні 0, false та порожній рядок.

[Умова](https://surkovkostiantyn.github.io/nmk/web_technology/lab_18_new.html)
