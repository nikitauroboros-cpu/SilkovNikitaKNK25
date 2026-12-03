export const SERVICES = Object.freeze([
    Object.freeze({ id: 'landing', title: 'Лендинг', price: 100 }),
    Object.freeze({ id: 'business', title: 'Сайт-візитка', price: 150 }),
    Object.freeze({ id: 'shop', title: 'Інтернет-магазин', price: 300 })
]);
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
export function sanitizeProductForCart(product) {
    const { description, rating, ...snapshot } = product;
    return snapshot;
}
export function diffObjects(previous, next) {
    return Object.fromEntries(Object.entries(next).filter(([key, value]) => !Object.hasOwn(previous, key) || !Object.is(previous[key], value)));
}
export function runCopyExperiment() {
    const original = { customer: { city: 'Київ' }, createdAt: new Date(), note: undefined };
    const shallow = { ...original };
    shallow.customer.city = 'Львів';
    const sharedBySpread = original.customer.city === 'Львів';
    const assigned = Object.assign({}, original);
    assigned.customer.city = 'Харків';
    const sharedByAssign = original.customer.city === 'Харків';
    const jsonCopy = JSON.parse(JSON.stringify(original));
    const deep = structuredClone(original);
    deep.customer.city = 'Одеса';
    const result = { sharedBySpread, sharedByAssign, deepIsolated: original.customer.city === 'Харків', jsonDateLost: !(jsonCopy.createdAt instanceof Date), jsonUndefinedLost: !Object.hasOwn(jsonCopy, 'note'), cloneDatePreserved: deep.createdAt instanceof Date, cloneUndefinedPreserved: Object.hasOwn(deep, 'note') };
    console.table(result);
    return result;
}
const text = value => String(value ?? '').trim().replace(/\s+/g, ' ');
const withoutNulls = value => Array.isArray(value) ? value.map(withoutNulls) : value && typeof value === 'object'
    ? Object.fromEntries(Object.entries(value).filter(([, item]) => item !== null).map(([key, item]) => [key, withoutNulls(item)])) : value;
export class OrderProcessingService {
    constructor({ currency = 'DEMO', allowedPaymentMethods = ['card_online', 'cash_on_delivery', 'apple_pay'] } = {}) {
        this.currency = currency;
        this.allowedPaymentMethods = Object.freeze([...allowedPaymentMethods]);
    }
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
    prepareRequestPayload(orderDTO) {
        return { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(orderDTO) };
    }
    parseServerResponse(rawJsonResponse) {
        let response;
        try { response = typeof rawJsonResponse === 'string' ? JSON.parse(rawJsonResponse) : rawJsonResponse; }
        catch { return { success: false, error: 'Некоректний JSON відповіді.' }; }
        if (!response || typeof response !== 'object' || !Object.hasOwn(response, 'success')) return { success: false, error: 'Відповідь не містить статусу.' };
        if (response.success !== true) return { success: false, error: String(response.error?.message ?? 'Не вдалося обробити заявку.') };
        const orderId = response.data?.order_id ?? null;
        if (typeof orderId !== 'string' || !orderId) return { success: false, error: 'Відсутній номер заявки.' };
        return { success: true, orderId, confirmationMessage: `Навчальну заявку ${orderId} сформовано. Дані нікуди не надіслано.` };
    }
}
