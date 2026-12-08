// Hệ thống thông báo dùng chung: toast, pill, snackbar hoàn tác, dấu tích và hộp xác nhận.
const ICON_PATHS = {
    success: '<path d="M5 13l4 4L19 7"/>',
    error: '<path d="M6 6l12 12M18 6L6 18"/>',
    warning: '<path d="M12 7.5v6M12 17v.01"/>',
    info: '<path d="M12 11v5.5M12 7.5v.01"/>',
};

const DEFAULT_TITLES = {
    success: 'Thành công',
    error: 'Có lỗi xảy ra',
    warning: 'Lưu ý',
    info: 'Thông báo',
};

const MAX_TOASTS = 5;
const toasts = [];
let activePill = null;
let activeOverlay = null;

function icon(type) {
    const paths = ICON_PATHS[type] ?? ICON_PATHS.info;

    return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
}

function element(tag, className, text) {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function iconBubble(className, type) {
    const bubble = element('span', className);
    bubble.innerHTML = icon(type);

    return bubble;
}

function layer(name) {
    let node = document.querySelector(`[data-nt-layer="${name}"]`);

    if (!node) {
        node = element('div', `nt-${name}`);
        node.dataset.ntLayer = name;
        document.body.append(node);
    }

    return node;
}

function normalize(input, defaults = {}) {
    const options = typeof input === 'string' ? { message: input } : { ...input };

    return { type: 'info', ...defaults, ...options };
}

// Bộ đếm có thể tạm dừng khi rê chuột để thanh đếm giờ và thời gian thật luôn khớp nhau.
function createTimer(node, duration, onDone) {
    let remaining = duration;
    let startedAt = 0;
    let handle = 0;

    node.style.setProperty('--nt-duration', `${duration}ms`);

    function start() {
        startedAt = performance.now();
        handle = window.setTimeout(onDone, Math.max(0, remaining));
        node.classList.remove('is-paused');
    }

    start();

    return {
        pause() {
            if (!handle) {
                return;
            }

            window.clearTimeout(handle);
            handle = 0;
            remaining -= performance.now() - startedAt;
            node.classList.add('is-paused');
        },
        resume() {
            if (!handle) {
                start();
            }
        },
        stop() {
            window.clearTimeout(handle);
            handle = 0;
        },
    };
}

function layoutStack() {
    const stack = layer('stack');
    let offset = 0;

    toasts.forEach((entry, index) => {
        entry.node.style.setProperty('--i', index);
        entry.node.style.setProperty('--y', `${offset}px`);
        entry.node.classList.toggle('is-back', index > 0);
        offset += entry.height;
    });

    // Trừ phần đệm 0.5rem phía dưới để thẻ xếp chồng phía sau chỉ lộ mép của thẻ thật.
    stack.style.setProperty('--nt-front-h', `${Math.max(0, (toasts[0]?.height ?? 0) - 8)}px`);
}

function dismissToast(entry) {
    if (entry.gone) {
        return;
    }

    entry.gone = true;
    entry.timer.stop();
    toasts.splice(toasts.indexOf(entry), 1);
    entry.node.classList.add('is-leaving');
    layoutStack();
    window.setTimeout(() => entry.node.remove(), 300);
}

function toast(input) {
    const options = normalize(input, { duration: 4500 });
    const existing = toasts.find((entry) => entry.key === `${options.type}:${options.message}`);

    if (existing) {
        existing.timer.stop();
        existing.timer = createTimer(existing.node, options.duration, () => dismissToast(existing));

        return existing;
    }

    const stack = layer('stack');

    if (!stack.dataset.ready) {
        stack.dataset.ready = '1';
        stack.setAttribute('role', 'region');
        stack.setAttribute('aria-label', 'Thông báo');
        ['mouseenter', 'focusin'].forEach((name) => {
            stack.addEventListener(name, () => toasts.forEach((entry) => entry.timer.pause()));
        });
        ['mouseleave', 'focusout'].forEach((name) => {
            stack.addEventListener(name, () => toasts.forEach((entry) => entry.timer.resume()));
        });
    }

    const node = element('div', `nt-toast nt-${options.type}`);
    const card = element('div', 'nt-card');
    const body = element('div', 'nt-card__body');
    const close = element('button', 'nt-card__close', '×');

    card.setAttribute('role', ['error', 'warning'].includes(options.type) ? 'alert' : 'status');
    close.type = 'button';
    close.setAttribute('aria-label', 'Đóng thông báo');

    if (options.title) {
        body.append(element('strong', 'nt-card__title', options.title));
    }

    if (options.message) {
        body.append(element('p', 'nt-card__message', options.message));
    }

    card.append(iconBubble('nt-card__icon', options.type), body, close, element('span', 'nt-card__bar'));
    node.append(card);
    stack.prepend(node);

    const entry = { node, key: `${options.type}:${options.message}`, height: node.offsetHeight, gone: false };
    entry.timer = createTimer(node, options.duration, () => dismissToast(entry));
    close.addEventListener('click', () => dismissToast(entry));

    toasts.unshift(entry);

    if (toasts.length > MAX_TOASTS) {
        dismissToast(toasts[toasts.length - 1]);
    }

    layoutStack();

    return entry;
}

function closePill(immediate = false) {
    const current = activePill;

    if (!current) {
        return;
    }

    activePill = null;
    current.timer.stop();
    current.node.classList.remove('is-open');

    window.setTimeout(() => {
        current.node.classList.add('is-leaving');
        window.setTimeout(() => current.node.remove(), 250);
    }, immediate ? 0 : 400);
}

// Viên thuốc nở rộng kiểu Dynamic Island: thu gọn thành biểu tượng rồi mở ra nội dung.
function pill(input) {
    const options = normalize(input, { duration: 5000 });

    closePill(true);

    const node = element('div', `nt-pill nt-${options.type}`);
    const inner = element('div', 'nt-pill__inner');
    const content = element('div', 'nt-pill__content');

    node.setAttribute('role', 'status');
    content.append(element('strong', 'nt-pill__title', options.title ?? DEFAULT_TITLES[options.type]));

    if (options.message) {
        content.append(element('span', 'nt-pill__message', options.message));
    }

    inner.append(content);
    node.append(iconBubble('nt-pill__icon', options.type), element('div', 'nt-pill__text'));
    node.querySelector('.nt-pill__text').append(inner);
    layer('pill-layer').append(node);

    const entry = { node, timer: createTimer(node, options.duration, () => closePill()) };
    activePill = entry;

    node.addEventListener('mouseenter', () => entry.timer.pause());
    node.addEventListener('mouseleave', () => entry.timer.resume());
    node.addEventListener('click', () => {
        if (activePill === entry) {
            closePill();
        }
    });

    window.setTimeout(() => node.classList.add('is-open'), 300);

    return entry;
}

// Snackbar hoàn tác: thao tác chỉ thật sự thực hiện khi hết giờ mà người dùng không bấm "Hoàn tác".
function undo(message, { onUndo, onCommit, duration = 6000, undoLabel = 'Hoàn tác' } = {}) {
    const node = element('div', 'nt-snack');
    const undoButton = element('button', 'nt-snack__undo', undoLabel);
    let finished = false;

    node.setAttribute('role', 'status');
    undoButton.type = 'button';
    node.append(element('span', 'nt-snack__message', message), undoButton, element('span', 'nt-snack__bar'));
    layer('snack-layer').append(node);

    function finish(callback) {
        if (finished) {
            return;
        }

        finished = true;
        timer.stop();
        node.classList.add('is-leaving');
        window.setTimeout(() => node.remove(), 250);
        callback?.();
    }

    const timer = createTimer(node, duration, () => finish(onCommit));
    node.addEventListener('mouseenter', () => timer.pause());
    node.addEventListener('mouseleave', () => timer.resume());
    undoButton.addEventListener('click', () => finish(onUndo));

    return {
        commit: () => finish(onCommit),
        // Dừng đếm giờ mà không gọi callback nào, dùng khi trang sắp đóng.
        stop: () => finish(),
    };
}

function openOverlay(dialog, { onClose, dismissible = true } = {}) {
    activeOverlay?.close();

    const overlay = element('div', 'nt-overlay');
    const previousFocus = document.activeElement;
    let closed = false;

    overlay.append(dialog);
    document.body.append(overlay);

    function close() {
        if (closed) {
            return;
        }

        closed = true;
        activeOverlay = null;
        document.removeEventListener('keydown', onKeydown, true);
        overlay.remove();
        previousFocus?.focus?.({ preventScroll: true });
        onClose?.();
    }

    function onKeydown(event) {
        if (event.key === 'Escape' && dismissible) {
            event.preventDefault();
            close();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusable = Array.from(dialog.querySelectorAll('button:not([disabled])'));

        if (focusable.length === 0) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    overlay.addEventListener('mousedown', (event) => {
        if (event.target === overlay && dismissible) {
            close();
        }
    });
    document.addEventListener('keydown', onKeydown, true);

    activeOverlay = { close };

    return { close, overlay };
}

// Dấu tích tự vẽ cho các thời điểm hoàn tất quan trọng như đặt hàng, thanh toán.
function tick(input) {
    const options = normalize(input, { type: 'success', duration: 5000, closeLabel: 'Đóng' });
    const dialog = element('div', `nt-dialog nt-${options.type}`);
    const mark = element('div', 'nt-tick');
    const closeButton = element('button', 'nt-btn nt-btn--primary', options.closeLabel);

    dialog.setAttribute('role', 'alertdialog');
    dialog.setAttribute('aria-modal', 'true');
    mark.innerHTML = '<svg viewBox="0 0 52 52" aria-hidden="true"><circle class="nt-tick__circle" cx="26" cy="26" r="24" pathLength="1"/><path class="nt-tick__check" d="M15 27l8 8 15-17" pathLength="1"/></svg>';
    closeButton.type = 'button';

    dialog.append(mark, element('h2', 'nt-dialog__title', options.title ?? DEFAULT_TITLES.success));

    if (options.message) {
        dialog.append(element('p', 'nt-dialog__message', options.message));
    }

    const actions = element('div', 'nt-dialog__actions');
    actions.append(closeButton);
    dialog.append(actions, element('span', 'nt-dialog__bar'));

    const { close } = openOverlay(dialog, { onClose: () => timer.stop() });
    const timer = createTimer(dialog, options.duration, close);

    closeButton.addEventListener('click', close);
    closeButton.focus();
}

function confirm(message, options = {}) {
    const { title = 'Xác nhận', confirmText = 'Đồng ý', cancelText = 'Huỷ', danger = false } = options;

    return new Promise((resolve) => {
        const dialog = element('div', `nt-dialog ${danger ? 'nt-error' : 'nt-warning'}`);
        const cancelButton = element('button', 'nt-btn nt-btn--ghost', cancelText);
        const confirmButton = element('button', `nt-btn ${danger ? 'nt-btn--danger' : 'nt-btn--primary'}`, confirmText);
        const actions = element('div', 'nt-dialog__actions');
        let answer = false;

        dialog.setAttribute('role', 'alertdialog');
        dialog.setAttribute('aria-modal', 'true');
        cancelButton.type = 'button';
        confirmButton.type = 'button';

        actions.append(cancelButton, confirmButton);
        dialog.append(
            iconBubble('nt-dialog__icon', 'warning'),
            element('h2', 'nt-dialog__title', title),
            element('p', 'nt-dialog__message', message),
            actions,
        );

        const { close } = openOverlay(dialog, { onClose: () => resolve(answer) });

        cancelButton.addEventListener('click', close);
        confirmButton.addEventListener('click', () => {
            answer = true;
            close();
        });

        // Với thao tác nguy hiểm, mặc định đặt tiêu điểm ở nút huỷ để tránh bấm nhầm.
        (danger ? cancelButton : confirmButton).focus();
    });
}

const notify = {
    toast,
    success: (input) => toast({ ...normalize(input), type: 'success' }),
    error: (input) => toast({ duration: 6000, ...normalize(input), type: 'error' }),
    warning: (input) => toast({ duration: 5500, ...normalize(input), type: 'warning' }),
    info: (input) => toast({ ...normalize(input), type: 'info' }),
    pill,
    undo,
    tick,
    confirm,
};

window.notify = notify;

export default notify;
