// Thay thế thông báo gốc của trình duyệt (alert, confirm, "Please fill out this field") bằng thông báo của ứng dụng.
import notify from './notify';
import { submitInline } from './page-ajax';

const confirmedForms = new WeakSet();
const pendingUndos = new Map();
let invalidFields = [];

window.alert = (message) => {
    notify.warning(String(message ?? ''));
};

function capitalize(text) {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

// Nhiều form trong dự án đặt <label> cạnh ô nhập mà không gắn for/id, nên tìm thêm nhãn ở các phần tử cha gần nhất.
function nearbyLabelText(field) {
    let container = field.parentElement;

    for (let depth = 0; container && depth < 3; depth++, container = container.parentElement) {
        const label = container.querySelector(':scope > label');

        if (label) {
            return label.textContent;
        }
    }

    return null;
}

function fieldLabel(field) {
    const raw = field.dataset.label
        || field.getAttribute('aria-label')
        || (field.type === 'radio' ? field.closest('fieldset')?.querySelector('legend')?.textContent : null)
        || field.labels?.[0]?.textContent
        || nearbyLabelText(field)
        || field.placeholder
        || '';

    const label = raw.replace(/[*:]/g, '').replace(/\s+/g, ' ').trim();

    return label === '' ? 'thông tin này' : label.toLowerCase();
}

function describeInvalidField(field) {
    const label = fieldLabel(field);
    const { validity } = field;

    if (validity.customError) {
        return field.validationMessage;
    }

    if (validity.valueMissing) {
        if (field instanceof HTMLSelectElement || field.type === 'radio') {
            return `Vui lòng chọn ${label}.`;
        }

        if (field.type === 'checkbox') {
            return `Vui lòng tích chọn ${label}.`;
        }

        if (field.type === 'file') {
            return `Vui lòng chọn tệp cho ${label}.`;
        }

        return `Vui lòng nhập ${label}.`;
    }

    if (validity.typeMismatch) {
        const formats = { email: 'email', url: 'đường dẫn (URL)' };

        return `${capitalize(label)} không đúng định dạng ${formats[field.type] ?? 'yêu cầu'}.`;
    }

    if (validity.tooShort) {
        return `${capitalize(label)} cần có ít nhất ${field.minLength} ký tự.`;
    }

    if (validity.tooLong) {
        return `${capitalize(label)} chỉ được tối đa ${field.maxLength} ký tự.`;
    }

    if (validity.rangeUnderflow) {
        return `${capitalize(label)} phải từ ${field.min} trở lên.`;
    }

    if (validity.rangeOverflow) {
        return `${capitalize(label)} không được vượt quá ${field.max}.`;
    }

    if (validity.patternMismatch && field.title) {
        return field.title;
    }

    return `${capitalize(label)} chưa hợp lệ.`;
}

function isFocusable(field) {
    return field.offsetParent !== null && !field.disabled;
}

function reportInvalidFields() {
    const fields = invalidFields;
    invalidFields = [];

    const groups = new Set(fields.map((field) => (field.type === 'radio' ? `${field.form?.id}:${field.name}` : field)));
    const first = fields.find(isFocusable) ?? fields[0];

    fields.forEach((field) => {
        field.classList.add('nt-invalid');
        field.setAttribute('aria-invalid', 'true');
    });

    if (isFocusable(first)) {
        first.focus({ preventScroll: true });
        first.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

    const extra = groups.size - 1;
    const suffix = extra > 0 ? ` (còn ${extra} mục khác chưa hợp lệ)` : '';

    notify.warning({ title: 'Vui lòng kiểm tra lại', message: describeInvalidField(first) + suffix });
}

// Chặn bong bóng cảnh báo mặc định của trình duyệt; form vẫn không được gửi đi khi dữ liệu chưa hợp lệ.
document.addEventListener('invalid', (event) => {
    const field = event.target;

    if (!(field instanceof HTMLElement)) {
        return;
    }

    event.preventDefault();
    invalidFields.push(field);

    if (invalidFields.length === 1) {
        window.setTimeout(reportInvalidFields, 0);
    }
}, true);

function clearInvalidState(event) {
    const field = event.target;

    if (field instanceof HTMLElement && field.classList.contains('nt-invalid') && field.checkValidity?.()) {
        field.classList.remove('nt-invalid');
        field.removeAttribute('aria-invalid');
    }
}

document.addEventListener('input', clearInvalidState);
document.addEventListener('change', clearInvalidState);

function sendInBackground(form) {
    fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        redirect: 'manual',
        keepalive: true,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
}

function startUndoableSubmit(form) {
    const target = form.closest('[data-undo-target], tr, li') ?? form;
    const previousDisplay = target.style.display;

    target.style.display = 'none';

    const entry = notify.undo(form.dataset.undo, {
        duration: Number(form.dataset.undoDuration) || 6000,
        onUndo() {
            pendingUndos.delete(form);
            target.style.display = previousDisplay;
        },
        onCommit() {
            pendingUndos.delete(form);

            if (pendingUndos.size === 0) {
                form.submit();
            } else {
                sendInBackground(form);
            }
        },
    });

    pendingUndos.set(form, entry);
}

// Nếu người dùng rời trang khi còn thao tác chờ hoàn tác, thực hiện luôn để không mất thao tác.
window.addEventListener('pagehide', () => {
    pendingUndos.forEach((entry, form) => {
        entry.stop();
        sendInBackground(form);
    });
    pendingUndos.clear();
});

document.addEventListener('submit', (event) => {
        // Skip GET filter forms - không chặn filter server-side
        if ((event.target.method || '').toLowerCase() === 'get') return;
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    const submitter = event.submitter;

    if (confirmedForms.has(form)) {
        confirmedForms.delete(form);
    } else {
        const source = [submitter, form].find((node) => node?.hasAttribute?.('data-confirm'));

        if (source) {
            event.preventDefault();

            notify.confirm(source.dataset.confirm, {
                title: source.dataset.confirmTitle,
                confirmText: source.dataset.confirmOk,
                danger: source.dataset.confirmTone === 'danger',
            }).then((accepted) => {
                if (accepted) {
                    confirmedForms.add(form);
                    form.requestSubmit(submitter ?? undefined);
                }
            });

            return;
        }
    }

    if (submitInline(event)) return;

    if (form.dataset.undo && !pendingUndos.has(form)) {
        event.preventDefault();
        startUndoableSubmit(form);
    }
});

function showFlashNotifications() {
    document.querySelectorAll('#nt-flash [data-type]').forEach((item) => {
        const options = { type: item.dataset.type, message: item.textContent.trim() };

        if (options.message === '') {
            return;
        }

        if (item.dataset.style === 'tick') {
            notify.tick({ ...options, title: item.dataset.title });
        } else if (item.dataset.style === 'pill') {
            notify.pill(options);
        } else {
            notify.toast(options);
        }
    });
}

showFlashNotifications();
