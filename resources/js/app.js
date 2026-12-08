// Khởi tạo Alpine.js cho các tương tác giao diện.
import Alpine from 'alpinejs';
import './form-feedback';

window.Alpine = Alpine;

const previewObjectUrls = new WeakMap();
let imagePreviewInputSequence = 0;

function configureImagePreviewRemoveButton(button, input, index, file) {
    if (!input.id) {
        input.id = `image-preview-input-${++imagePreviewInputSequence}`;
    }

    button.type = 'button';
    button.dataset.imagePreviewInputId = input.id;
    button.dataset.imagePreviewRemoveIndex = String(index);
    button.setAttribute('aria-label', `Gỡ ảnh ${file.name}`);
    button.textContent = 'Gỡ ảnh';
}

document.addEventListener('click', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const button = target.closest('button[data-image-preview-remove-index]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    const input = document.getElementById(button.dataset.imagePreviewInputId ?? '');
    const index = Number(button.dataset.imagePreviewRemoveIndex);

    if (!(input instanceof HTMLInputElement) || !Number.isInteger(index)) {
        console.error('Image preview remove button is not linked to a valid file input.');
        return;
    }

    const files = Array.from(input.files ?? []);

    if (index < 0 || index >= files.length) {
        console.error('Image preview remove button has an invalid file index.');
        return;
    }

    const remainingFiles = new DataTransfer();

    files.forEach((file, fileIndex) => {
        if (fileIndex !== index) {
            remainingFiles.items.add(file);
        }
    });

    input.files = remainingFiles.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
});

document.addEventListener('click', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const button = target.closest('button[data-image-preview-url-clear]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    const input = document.querySelector(button.dataset.imagePreviewUrlClear ?? '');

    if (!(input instanceof HTMLInputElement)) {
        console.error('Image URL remove button is not linked to a valid input.');
        return;
    }

    input.value = '';
    input.dispatchEvent(new Event('input', { bubbles: true }));
});

document.addEventListener('change', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || !input.dataset.imagePreviewTarget) {
        return;
    }

    const preview = document.querySelector(input.dataset.imagePreviewTarget);

    if (!preview) {
        console.error(`Image preview target not found: ${input.dataset.imagePreviewTarget}`);
        return;
    }

    for (const objectUrl of previewObjectUrls.get(input) ?? []) {
        URL.revokeObjectURL(objectUrl);
    }

    const form = input.form;
    const selectedPrimary = form?.querySelector('input[name="primary_image"]:checked') ?? null;
    const selectedPrimaryFile = selectedPrimary?.dataset.imagePrimaryFileName
        ? {
            name: selectedPrimary.dataset.imagePrimaryFileName,
            size: selectedPrimary.dataset.imagePrimaryFileSize,
            lastModified: selectedPrimary.dataset.imagePrimaryFileLastModified,
        }
        : null;
    const previewItems = preview.querySelector('[data-image-preview-grid]') ?? preview;
    previewItems.replaceChildren();

    const objectUrls = [];
    let selectedPreviewPrimaryFound = false;
    const templateSelector = input.dataset.imagePreviewTemplate;
    const template = templateSelector ? document.querySelector(templateSelector) : null;

    if (templateSelector && !(template instanceof HTMLTemplateElement)) {
        console.error(`Image preview template not found: ${templateSelector}`);
        preview.classList.add('hidden');
        return;
    }

    Array.from(input.files ?? []).forEach((file, index) => {
        if (!file.type.startsWith('image/')) {
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        objectUrls.push(objectUrl);

        if (template instanceof HTMLTemplateElement) {
            const content = template.content.cloneNode(true);
            const image = content.querySelector('[data-image-preview-image]');

            if (!(image instanceof HTMLImageElement)) {
                console.error('Image preview template needs an image element.');
                return;
            }

            image.src = objectUrl;
            image.alt = file.name;

            const fileName = content.querySelector('[data-image-preview-filename]');
            if (fileName) {
                fileName.textContent = file.name;
            }

            const colorInput = content.querySelector('[data-image-color-value]');
            if (colorInput instanceof HTMLSelectElement) {
                colorInput.name = `new_image_attribute_value_ids[${index}]`;
            }

            const primaryInput = content.querySelector('[data-image-primary]');
            if (primaryInput instanceof HTMLInputElement) {
                primaryInput.name = 'primary_image';
                primaryInput.value = `new:${index}`;
                primaryInput.dataset.imagePrimaryFileName = file.name;
                primaryInput.dataset.imagePrimaryFileSize = String(file.size);
                primaryInput.dataset.imagePrimaryFileLastModified = String(file.lastModified);
                primaryInput.checked = selectedPrimaryFile !== null
                    && selectedPrimaryFile.name === file.name
                    && selectedPrimaryFile.size === String(file.size)
                    && selectedPrimaryFile.lastModified === String(file.lastModified);
                selectedPreviewPrimaryFound = selectedPreviewPrimaryFound || primaryInput.checked;
            }

            const removeButton = content.querySelector('[data-image-preview-remove]');
            if (removeButton instanceof HTMLButtonElement) {
                configureImagePreviewRemoveButton(removeButton, input, index, file);
            } else {
                console.error('Image preview template needs a remove button.');
            }

            previewItems.append(content);
            return;
        }

        const previewCard = document.createElement('div');
        previewCard.className = 'relative inline-block';

        const image = document.createElement('img');
        image.src = objectUrl;
        image.alt = file.name;
        image.className = 'h-20 w-20 rounded-lg border object-cover';

        const removeButton = document.createElement('button');
        removeButton.className = 'absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-base leading-none text-white shadow hover:bg-red-700';
        configureImagePreviewRemoveButton(removeButton, input, index, file);
        removeButton.textContent = '×';

        previewCard.append(image, removeButton);
        previewItems.append(previewCard);
    });

    if (!form?.querySelector('input[name="primary_image"]:checked:not(:disabled)')) {
        const primaryInput = previewItems.querySelector('[data-image-primary]');

        if (primaryInput instanceof HTMLInputElement) {
            primaryInput.checked = true;
        }
    } else if (selectedPrimaryFile !== null && !selectedPreviewPrimaryFound) {
        const hasExistingPrimary = form.querySelector(
            'input[name="primary_image"][value^="existing:"]:checked:not(:disabled)'
        );

        if (!hasExistingPrimary) {
            const primaryInput = previewItems.querySelector('[data-image-primary]');

            if (primaryInput instanceof HTMLInputElement) {
                primaryInput.checked = true;
            }
        }
    }

    previewObjectUrls.set(input, objectUrls);
    preview.classList.toggle('hidden', previewItems.childElementCount === 0);
    input.dispatchEvent(new CustomEvent('image-preview-updated', { bubbles: true }));
});

function updateImageUrlPreview(input) {
    const image = document.querySelector(input.dataset.imagePreviewUrlTarget);

    if (!(image instanceof HTMLImageElement)) {
        console.error(`Image URL preview target not found: ${input.dataset.imagePreviewUrlTarget}`);
        return;
    }

    const container = image.closest('[data-image-preview-container]');

    if (!container) {
        console.error('Image URL preview needs a container.');
        return;
    }

    const url = input.value.trim();

    if (!/^https?:\/\//i.test(url)) {
        image.removeAttribute('src');
        container.classList.add('hidden');
        return;
    }

    image.onerror = () => container.classList.add('hidden');
    image.onload = () => container.classList.remove('hidden');
    image.src = url;
    container.classList.remove('hidden');
}

document.addEventListener('input', (event) => {
    const input = event.target;

    if (input instanceof HTMLInputElement && input.dataset.imagePreviewUrlTarget) {
        updateImageUrlPreview(input);
    }
});

document.querySelectorAll('input[data-image-preview-url-target]').forEach((input) => {
    if (input instanceof HTMLInputElement) {
        updateImageUrlPreview(input);
    }
});

Alpine.start();
