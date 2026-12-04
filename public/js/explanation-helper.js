/**
 * Ho tro nghiep vu Giai trinh phia trinh duyet:
 * 1. Nen anh bang HTML5 Canvas (canh dai toi da 1600px, JPEG 75%) truoc khi upload.
 * 2. Luu nhap tu dong vao localStorage (tranh mat noi dung khi mat mang).
 * 3. Luu cac ma ca dung gan day + loc nhanh danh sach ma ca.
 * 4. Gui form qua XMLHttpRequest co thanh tien do upload.
 */
window.ExplanationFormHelper = (function () {
    const RECENT_CODES_KEY = 'gt_recent_shift_codes';
    const MAX_LONG_EDGE = 1600;
    const JPEG_QUALITY = 0.75;

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function getRecentCodes() {
        try {
            const raw = localStorage.getItem(RECENT_CODES_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (_) {
            return [];
        }
    }

    function pushRecentCode(code) {
        if (!code) return;
        try {
            const list = getRecentCodes().filter(c => c !== code);
            list.unshift(code);
            localStorage.setItem(RECENT_CODES_KEY, JSON.stringify(list.slice(0, 6)));
        } catch (_) {}
    }

    function compressImageFile(file) {
        return new Promise((resolve, reject) => {
            if (!file.type || !file.type.startsWith('image/')) {
                reject(new Error('Tệp "' + file.name + '" không phải là hình ảnh hợp lệ.'));
                return;
            }
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('Không thể đọc tệp ảnh "' + file.name + '".'));
            reader.onload = (ev) => {
                const img = new Image();
                img.onerror = () => reject(new Error('Định dạng ảnh "' + file.name + '" không được trình duyệt hỗ trợ. Vui lòng chụp lại ở định dạng JPG/PNG.'));
                img.onload = () => {
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    const longest = Math.max(w, h);
                    if (longest > MAX_LONG_EDGE) {
                        const ratio = MAX_LONG_EDGE / longest;
                        w = Math.max(1, Math.round(w * ratio));
                        h = Math.max(1, Math.round(h * ratio));
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            reject(new Error('Lỗi nén ảnh trên trình duyệt.'));
                            return;
                        }
                        const safeBase = (file.name || 'evidence').replace(/\.[^.]+$/, '');
                        const compressed = new File([blob], safeBase + '.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                        resolve({
                            file: compressed,
                            originalSize: file.size,
                            compressedSize: compressed.size,
                            previewUrl: URL.createObjectURL(compressed)
                        });
                    }, 'image/jpeg', JPEG_QUALITY);
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    function initForm(formEl) {
        if (!formEl || formEl.dataset.gtBound === '1') return;
        formEl.dataset.gtBound = '1';

        const draftKey = formEl.dataset.draftKey || '';
        const maxFiles = parseInt(formEl.dataset.maxFiles || '5', 10);
        const codeSelect = formEl.querySelector('[data-gt-code-select]');
        const codeSearch = formEl.querySelector('[data-gt-code-search]');
        const recentWrap = formEl.querySelector('[data-gt-recent-codes]');
        const reasonInput = formEl.querySelector('[data-gt-reason]');
        const draftBadge = formEl.querySelector('[data-gt-draft-status]');
        const previewWrap = formEl.querySelector('[data-gt-preview-list]');
        const fileInputs = formEl.querySelectorAll('[data-gt-file-input]');
        const errorBox = formEl.querySelector('[data-gt-error-box]');
        const progressWrap = formEl.querySelector('[data-gt-progress-wrap]');
        const progressBar = formEl.querySelector('[data-gt-progress-bar]');
        const submitBtn = formEl.querySelector('[data-gt-submit-btn]');

        let attachedItems = [];

        function showError(msg) {
            if (!errorBox) return;
            errorBox.textContent = msg;
            errorBox.classList.remove('d-none');
        }
        function clearError() {
            if (!errorBox) return;
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        }

        // 1. Render recent shift codes
        if (recentWrap && codeSelect) {
            const recents = getRecentCodes();
            const validOptions = new Set(Array.from(codeSelect.options).map(o => o.value).filter(Boolean));
            const usable = recents.filter(c => validOptions.has(c));
            if (usable.length > 0) {
                recentWrap.innerHTML = '<span class="text-muted small me-1">Gần đây:</span>' + usable.map(c =>
                    `<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 me-1 mb-1" data-pick-code="${c}">${c}</button>`
                ).join('');
                recentWrap.querySelectorAll('[data-pick-code]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        codeSelect.value = btn.dataset.pickCode;
                        saveDraft();
                    });
                });
            }
        }

        // 2. Quick search shift codes
        if (codeSearch && codeSelect) {
            const allOptions = Array.from(codeSelect.options).map(o => ({
                value: o.value,
                text: o.textContent
            }));
            codeSearch.addEventListener('input', () => {
                const q = codeSearch.value.trim().toLowerCase();
                const currentVal = codeSelect.value;
                codeSelect.innerHTML = '';
                allOptions.forEach(opt => {
                    if (opt.value === '' || opt.text.toLowerCase().includes(q)) {
                        const el = document.createElement('option');
                        el.value = opt.value;
                        el.textContent = opt.text;
                        if (opt.value === currentVal) el.selected = true;
                        codeSelect.appendChild(el);
                    }
                });
            });
        }

        // 3. Reason template buttons
        formEl.querySelectorAll('[data-gt-template]').forEach(btn => {
            btn.addEventListener('click', () => {
                if (reasonInput) {
                    reasonInput.value = btn.dataset.gtTemplate;
                    reasonInput.focus();
                    saveDraft();
                }
            });
        });

        // 4. Auto-save & restore draft
        function saveDraft() {
            if (!draftKey) return;
            try {
                const payload = {
                    code: codeSelect ? codeSelect.value : '',
                    reason: reasonInput ? reasonInput.value : '',
                    savedAt: Date.now()
                };
                localStorage.setItem(draftKey, JSON.stringify(payload));
                if (draftBadge) {
                    draftBadge.textContent = 'Đã lưu nháp tự động';
                    draftBadge.classList.remove('d-none');
                }
            } catch (_) {}
        }

        function clearDraft() {
            if (!draftKey) return;
            try { localStorage.removeItem(draftKey); } catch (_) {}
        }

        if (draftKey) {
            try {
                const saved = localStorage.getItem(draftKey);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (codeSelect && !codeSelect.value && parsed.code) codeSelect.value = parsed.code;
                    if (reasonInput && !reasonInput.value && parsed.reason) reasonInput.value = parsed.reason;
                    if (draftBadge && (parsed.code || parsed.reason)) {
                        draftBadge.textContent = 'Đã khôi phục bản nháp chưa gửi';
                        draftBadge.classList.remove('d-none');
                    }
                }
            } catch (_) {}
        }

        if (codeSelect) codeSelect.addEventListener('change', saveDraft);
        if (reasonInput) reasonInput.addEventListener('input', saveDraft);

        // 5. Image previews & client-side compression
        function renderPreviews() {
            if (!previewWrap) return;
            if (attachedItems.length === 0) {
                previewWrap.innerHTML = '';
                return;
            }
            previewWrap.innerHTML = attachedItems.map((item, idx) => `
                <div class="d-inline-flex flex-column align-items-center border rounded p-1 bg-white position-relative" style="width:94px;">
                    <img src="${item.previewUrl}" alt="preview" style="width:82px;height:66px;object-fit:cover;border-radius:4px;">
                    <small class="text-muted text-truncate w-100 text-center" style="font-size:10px;" title="${item.file.name}">
                        ${formatSize(item.originalSize)} → <strong>${formatSize(item.compressedSize)}</strong>
                    </small>
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 d-flex align-items-center justify-content-center"
                            style="width:22px;height:22px;min-height:22px;border-radius:50%;transform:translate(30%,-30%);"
                            data-remove-idx="${idx}" title="Xóa ảnh">&times;</button>
                </div>
            `).join('');

            previewWrap.querySelectorAll('[data-remove-idx]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.removeIdx, 10);
                    if (attachedItems[idx]) {
                        URL.revokeObjectURL(attachedItems[idx].previewUrl);
                        attachedItems.splice(idx, 1);
                        renderPreviews();
                    }
                });
            });
        }

        fileInputs.forEach(inp => {
            inp.addEventListener('change', async () => {
                clearError();
                const picked = Array.from(inp.files || []);
                inp.value = '';
                if (!picked.length) return;

                if (attachedItems.length + picked.length > maxFiles) {
                    showError(`Chỉ được đính kèm tối đa ${maxFiles} ảnh cho mỗi lần gửi.`);
                    return;
                }

                for (const file of picked) {
                    try {
                        const result = await compressImageFile(file);
                        attachedItems.push(result);
                    } catch (err) {
                        showError(err.message || 'Không thể nén ảnh đã chọn.');
                    }
                }
                renderPreviews();
            });
        });

        // 6. Submit via XHR with progress bar (keeps draft on network error!)
        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            clearError();

            const fd = new FormData(formEl);
            // Xoa file input goc, gan cac file anh da nen bang Canvas
            fd.delete('evidence_files[]');
            attachedItems.forEach(item => {
                fd.append('evidence_files[]', item.file, item.file.name);
            });

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.origText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang gửi...';
            }
            if (progressWrap && progressBar) {
                progressWrap.classList.remove('d-none');
                progressBar.style.width = '15%';
                progressBar.textContent = '15%';
            }

            const xhr = new XMLHttpRequest();
            xhr.open('POST', formEl.action, true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.onprogress = (evt) => {
                if (evt.lengthComputable && progressBar) {
                    const pct = Math.min(95, Math.round((evt.loaded / evt.total) * 100));
                    progressBar.style.width = pct + '%';
                    progressBar.textContent = pct + '%';
                }
            };

            xhr.onload = () => {
                let json = null;
                try { json = JSON.parse(xhr.responseText); } catch (_) {}

                if (xhr.status >= 200 && xhr.status < 300) {
                    if (progressBar) {
                        progressBar.style.width = '100%';
                        progressBar.textContent = '100%';
                    }
                    if (codeSelect && codeSelect.value) pushRecentCode(codeSelect.value);
                    clearDraft();
                    window.location.reload();
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = submitBtn.dataset.origText || 'Gửi giải trình';
                    }
                    if (progressWrap) progressWrap.classList.add('d-none');

                    if (json && json.errors) {
                        const firstKey = Object.keys(json.errors)[0];
                        showError(json.errors[firstKey][0] || 'Dữ liệu gửi lên chưa hợp lệ.');
                    } else if (json && json.message) {
                        showError(json.message);
                    } else {
                        showError('Có lỗi xảy ra (HTTP ' + xhr.status + '). Nội dung bạn nhập vẫn được giữ lại để thử gửi lại.');
                    }
                }
            };

            xhr.onerror = () => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitBtn.dataset.origText || 'Gửi giải trình';
                }
                if (progressWrap) progressWrap.classList.add('d-none');
                showError('Mất kết nối mạng! Nội dung biểu mẫu và bản nháp đã được giữ nguyên, hãy kiểm tra mạng và bấm Gửi lại.');
            };

            xhr.send(fd);
        });
    }

    function scan() {
        document.querySelectorAll('form[data-gt-explanation-form]').forEach(initForm);
    }

    function openImageZoom(url, caption) {
        const modalEl = document.getElementById('gtImageZoomModal');
        if (!modalEl) {
            window.open(url, '_blank');
            return;
        }
        const img = modalEl.querySelector('img');
        const title = modalEl.querySelector('.modal-title');
        if (img) img.src = url;
        if (title) title.textContent = caption || 'Ảnh bằng chứng';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    document.addEventListener('DOMContentLoaded', scan);
    document.addEventListener('livewire:initialized', () => {
        if (window.Livewire && Livewire.hook) {
            Livewire.hook('morph.updated', () => setTimeout(scan, 30));
        }
    });

    return { scan, openImageZoom };
})();
