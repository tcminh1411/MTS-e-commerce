import notify from './notify';

const main = document.querySelector('main[data-mts-page]');
const page = main?.dataset.mtsPage;
const base = main ? new URL(main.dataset.mtsBase, location.href).pathname.replace(/\/$/, '') : '';
const lists = new Set([
    'products.index', 'orders.index', 'wishlist.index', 'admin.orders.index',
    'admin.products.index', 'admin.inventories.index', 'admin.import_receipts.index',
    'admin.orders.returns.index',
]);
const pending = new Map();
let writing = false;
let reading = null;
let listUrl = location.pathname + location.search;

function busy(node, value) {
    if (value) node.setAttribute('aria-busy', 'true');
    else node.removeAttribute('aria-busy');
    node.classList.toggle('opacity-60', value);
    node.classList.toggle('cursor-wait', value);
}

function actionType(url, form) {
    if (url.origin !== location.origin || !url.pathname.startsWith(base + '/')) return;
    const path = url.pathname.slice(base.length);
    if (path === '/cart' && !form.querySelector('[name="_method"]')) return 'add';
    if (page === 'cart.index' && /^\/cart(?:\/\d+)?$/.test(path)) return 'cart';
    if (/^\/wishlist\/[^/]+$/.test(path)) return 'wishlist';
    if (/^\/stock-alerts\/[^/]+$/.test(path)) return 'alert';
    if (page === 'orders.show' && /^\/orders\/[^/]+\/(cancel|confirm-received)$/.test(path)) return 'order';
}

function badge(kind, count) {
    const path = base + '/' + kind;
    for (const link of document.querySelectorAll('header a[href]')) {
        if (new URL(link.href).pathname !== path) continue;
        let label = link.querySelector('[data-mts-count], span.bg-red-700');
        if (!label) {
            // Some mobile links initially render the count as plain text.
            for (const node of link.childNodes) {
                if (node.nodeType === Node.TEXT_NODE) node.textContent = node.textContent.replace(/\(\d+\)\s*$/, '');
            }
            label = document.createElement('span');
            label.className = link.classList.contains('relative')
                ? 'absolute -right-2 -top-1 rounded-full bg-red-700 px-1.5 text-[10px] text-white'
                : 'ml-1 text-xs font-semibold';
            link.append(label);
        }
        label.dataset.mtsCount = kind;
        label.hidden = !Number(count);
        label.textContent = String(count);
        label.setAttribute('aria-live', 'polite');
    }
}

function replaceContent(html) {
    const template = document.createElement('template');
    template.innerHTML = html;
    if (!template.content.childElementCount || template.content.querySelector('script')) {
        throw new Error('Không thể hiển thị nội dung mới. Vui lòng tải lại trang.');
    }
    main.replaceChildren(template.content);
}

let quantityTimer;
let checkoutRequested = false;
const quantitySelector = 'input[data-cart-quantity]';

function enableAutoSave() {
    for (const button of main.querySelectorAll('[data-cart-save]')) button.style.display = 'none';
}

function changedQuantities() {
    return Array.from(main.querySelectorAll(quantitySelector))
        .filter(input => input.value !== input.defaultValue && !pending.has(input.form.action));
}

function saveNextQuantity() {
    clearTimeout(quantityTimer);
    quantityTimer = null;
    if (writing || pending.size) return;

    const changed = changedQuantities();
    const next = changed.find(input => input.validity.valid && input.valueAsNumber > 0);
    if (next) {
        next.form.requestSubmit();
    } else if (changed.length) {
        checkoutRequested = false;
        const input = changed[0];
        if (input.valueAsNumber === 0) {
            notify.info('Dùng nút × để xóa sản phẩm hoặc nhấn Enter để xác nhận số lượng 0.');
        } else {
            input.reportValidity();
        }
    } else if (checkoutRequested) {
        checkoutRequested = false;
        const checkout = Array.from(main.querySelectorAll('a[href]'))
            .find(link => new URL(link.href).pathname === base + '/checkout');
        if (checkout) location.assign(checkout.href);
        else notify.info('Vui lòng kiểm tra lại tồn kho trước khi thanh toán.');
    }
}

function updateCart(html, submitted, sentQuantity) {
    const focused = document.activeElement?.matches(quantitySelector) ? document.activeElement.form.action : null;
    const drafts = new Map();
    const quantities = () => main.querySelectorAll('input[name="quantity"]');
    for (const input of quantities()) {
        const previous = input.form === submitted ? sentQuantity : input.defaultValue;
        if (input.value !== previous) drafts.set(input.form.action, input.value);
    }
    replaceContent(html);
    enableAutoSave();
    for (const input of quantities()) {
        if (drafts.has(input.form.action)) input.value = drafts.get(input.form.action);
        if (focused === input.form.action) input.focus({ preventScroll: true });
    }
    for (const form of main.querySelectorAll('form[data-undo]')) {
        if (pending.has(form.action)) form.closest('tr')?.setAttribute('hidden', '');
    }
}

function errorMessage(status, data) {
    const messages = {
        401: 'Vui lòng đăng nhập lại.', 403: 'Bạn không có quyền thực hiện thao tác này.',
        404: 'Dữ liệu không còn tồn tại. Vui lòng tải lại trang.',
        419: 'Phiên đã hết hạn. Vui lòng tải lại trang.',
        429: 'Bạn thao tác quá nhanh. Vui lòng thử lại sau.',
    };
    if (status === 422) return Object.values(data.errors ?? {}).flat()[0] || data.message || 'Dữ liệu chưa hợp lệ.';
    return messages[status] || (status === 409 && data.message) || 'Chưa xác nhận được kết quả. Hãy tải lại trang để kiểm tra.';
}

async function write(form, url, type, body) {
    writing = true;
    const quantitySave = type === 'cart' && form.querySelector(quantitySelector);
    const target = type === 'order' || (type === 'cart' && !quantitySave) ? main : form;
    busy(target, true);
    if (!quantitySave) target.inert = true;
    let saved = false;
    const abort = new AbortController();
    const timer = setTimeout(() => abort.abort(), 20000);
    try {
        const response = await fetch(url, {
            method: 'POST', body, signal: abort.signal,
            credentials: 'same-origin', redirect: 'error', cache: 'no-store',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await response.json().catch(() => ({}));
        if (type === 'order' && response.status === 409 && data.html) replaceContent(data.html);
        if (!response.ok || !data.ok) throw new Error(errorMessage(response.status, data));
        if (type === 'cart') {
            target.inert = false;
            updateCart(data.html, form, body.get('quantity'));
            saved = true;
        }
        if (type === 'order') replaceContent(data.html);
        if (type === 'add' || type === 'cart') {
            badge('cart', data.count);
            if (form.closest('[role="dialog"]')) form.dispatchEvent(new CustomEvent('close', { bubbles: true }));
        }
        if (type === 'wishlist') {
            badge('wishlist', data.count);
            if (page === 'wishlist.index') {
                const list = new URL(location.href);
                const maxPage = Math.max(1, Math.ceil(data.count / 12));
                if (Number(list.searchParams.get('page')) > maxPage) list.searchParams.set('page', maxPage);
                await loadList(list, 'replace');
            } else {
                const button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.title = data.active ? 'Xoá khỏi yêu thích' : 'Thêm vào yêu thích';
                    button.setAttribute('aria-pressed', String(data.active));
                    for (const c of ['text-red-500','border-red-300','bg-red-50']) button.classList.toggle(c, data.active);
                    button.querySelector('svg')?.setAttribute('fill', data.active ? 'currentColor' : 'none');
                }
            }
        }
        if (!quantitySave && !(type === 'cart' && form.dataset.undo)) notify.success(data.message || 'Đã thêm vào giỏ hàng.');
    } catch (error) {
        if (type === 'cart') {
            checkoutRequested = false;
            clearTimeout(quantityTimer);
            quantityTimer = null;
            if (quantitySave) {
                const retry = form.querySelector('[data-cart-save]');
                if (retry) retry.style.display = '';
            }
            for (const current of main.querySelectorAll('form[data-undo]')) {
                if (current.action === form.action) current.closest('tr')?.removeAttribute('hidden');
            }
        }
        notify.error(error instanceof TypeError || error.name === 'AbortError'
            ? 'Mất kết nối. Hãy tải lại để kiểm tra trước khi gửi tiếp.' : error.message);
    } finally {
        clearTimeout(timer);
        target.inert = false;
        busy(target, false);
        writing = false;
        if (saved && !quantityTimer) saveNextQuantity();
    }
}

// Serialize delayed removals so a late response cannot restore an older cart.
let removals = Promise.resolve();
function deferRemoval(form, url, body) {
    const key = form.action;
    if (pending.has(key)) return;
    form.closest('tr')?.setAttribute('hidden', '');
    const entry = notify.undo(form.dataset.undo, {
        duration: Number(form.dataset.undoDuration) || 6000,
        onUndo() {
            pending.delete(key);
            if (!quantityTimer) saveNextQuantity();
            for (const current of main.querySelectorAll('form[data-undo]')) {
                if (current.action === key) current.closest('tr')?.removeAttribute('hidden');
            }
        },
        onCommit() {
            removals = removals.then(async () => {
                if (!pending.delete(key)) return;
                await write(form, url, 'cart', body);
            });
        },
    });
    pending.set(key, { entry, body, url });
}

export function submitInline(event) {
    const form = event.target;
    if (!main || !main.contains(form) || form.method !== 'post' || !window.fetch) return false;
    const button = event.submitter;
    const url = new URL(button?.hasAttribute('formaction') ? button.formAction : form.action);
    const type = actionType(url, form);
    if (!type) return false;
    event.preventDefault();
    if (writing || reading) {
        notify.info('Vui lòng đợi thao tác đang xử lý.');
        return true;
    }
    const quantity = type === 'cart' && form.querySelector(quantitySelector);
    if (quantity) {
        clearTimeout(quantityTimer);
        quantityTimer = null;
        if (quantity.valueAsNumber === 0) {
            const removal = form.closest('tr')?.querySelector('form[data-undo]');
            if (removal) {
                quantity.value = quantity.defaultValue;
                removal.requestSubmit();
                return true;
            }
        }
    }
    const body = new FormData(form);
    if (button?.name) body.append(button.name, button.value);
    if (type === 'cart' && form.dataset.undo) deferRemoval(form, url, body);
    else if (pending.size) notify.info('Hãy hoàn tác hoặc đợi xóa xong trước khi cập nhật giỏ.');
    else void write(form, url, type, body);
    return true;
}

window.addEventListener('pagehide', () => {
    for (const { entry, url, body } of pending.values()) {
        entry.stop();
        fetch(url, { method:'POST', body, keepalive:true, redirect:'manual',
            headers: { Accept:'application/json' } }).catch(() => {});
    }
    pending.clear();
});

// Only replace the current listing. Leave detail pages, downloads and payments to the browser.
async function loadList(url, mode = 'push', scroll = false) {
    reading?.abort();
    const controller = new AbortController();
    reading = controller;
    const timer = setTimeout(() => controller.abort(), 15000);
    busy(main, true);
    try {
        const response = await fetch(url, {
            signal: controller.signal, cache: 'no-store', credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-MTS-List': page },
        });
        if (controller !== reading) return;
        if (response.redirected || !response.ok) throw new Error('navigation');
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (controller !== reading) return;
        const next = doc.querySelector('main[data-mts-page]');
        if (next?.dataset.mtsPage !== page) throw new Error('navigation');
        replaceContent(next.innerHTML);
        if (doc.title) document.title = doc.title;
        if (mode === 'push' && url.href !== location.href) history.pushState(null, '', url);
        if (mode === 'replace') history.replaceState(history.state, '', url);
        listUrl = url.pathname + url.search;
        if (page === 'products.index') {
            for (const q of document.querySelectorAll('header input[name="q"]')) q.value = url.searchParams.get('q') || '';
        }
        if (scroll) main.scrollIntoView({ block:'start' });
    } catch {
        if (controller !== reading) return;
        if (mode !== 'push') location.replace(url.href);
        else location.assign(url.href);
    } finally {
        clearTimeout(timer);
        if (reading === controller) {
            reading = null;
            busy(main, false);
        }
    }
}

function samePage(url) {
    return url.origin === location.origin && url.pathname === location.pathname && !url.hash;
}

if (main && window.fetch && lists.has(page)) {
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'get' || form.target || event.submitter?.hasAttribute('formaction')) return;
        if (!main.contains(form) && !(page === 'products.index' && form.closest('header'))) return;
        const url = new URL(form.action);
        if (!samePage(url)) return;
        event.preventDefault();
        if (writing) return notify.info('Vui lòng đợi thao tác đang xử lý.');
        const params = new URLSearchParams(new FormData(form));
        if (event.submitter?.name) params.append(event.submitter.name, event.submitter.value);
        url.search = params.toString();
        void loadList(url, 'push', true);
    });
    main.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey ||
            event.altKey || event.shiftKey || link.target || link.hasAttribute('download') || link.getAttribute('href').startsWith('#')) return;
        const url = new URL(link.href);
        if (!samePage(url) || url.searchParams.has('export')) return;
        event.preventDefault();
        if (!writing) void loadList(url, 'push', url.searchParams.has('page'));
    });
    window.addEventListener('popstate', () => {
        if (reading || listUrl !== location.pathname + location.search) void loadList(new URL(location.href), 'pop');
    });
}

if (page === 'cart.index' && window.fetch && HTMLFormElement.prototype.requestSubmit) {
    enableAutoSave();
    main.addEventListener('input', event => {
        if (!event.target.matches(quantitySelector)) return;
        clearTimeout(quantityTimer);
        quantityTimer = setTimeout(saveNextQuantity, 450);
    });

    main.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || new URL(link.href).pathname !== base + '/checkout') return;
        if (pending.size) {
            event.preventDefault();
            notify.info('Vui lòng đợi xóa xong hoặc hoàn tác trước khi thanh toán.');
        } else if (writing || changedQuantities().length) {
            event.preventDefault();
            checkoutRequested = true;
            saveNextQuantity();
        }
    });
}
