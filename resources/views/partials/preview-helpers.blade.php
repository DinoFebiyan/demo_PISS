<script>
    /* ============================================================
       Helper global: tombol hapus (×) pada preview gambar
       dan render ulang preview multi-upload.
       ============================================================ */
    if (!window.renderPreviewMultiUpload) {
        window.buatTombolHapusPreview = function (wrapper, onRemove) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.title = 'Hapus gambar';
            btn.setAttribute('aria-label', 'Hapus gambar');
            btn.innerHTML = '&times;';
            btn.style.cssText = 'position:absolute;top:-6px;right:-6px;width:22px;height:22px;border-radius:50%;border:none;background:#ef4444;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:700;line-height:1;box-shadow:0 2px 4px rgba(0,0,0,.25);padding:0;z-index:2;';
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                onRemove();
            });
            wrapper.appendChild(btn);
        };

        window.renderPreviewMultiUpload = function (input, filesArray, container, display, emptyText, onChange) {
            if (!container) return;
            container.innerHTML = '';
            filesArray.forEach(function (file, index) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const wrapper = document.createElement('div');
                    wrapper.style.cssText = 'position:relative;display:inline-block;';
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.cssText = 'width:100px;height:100px;object-fit:cover;border-radius:6px;border:1px dashed #A87C7C;';
                    wrapper.appendChild(img);
                    window.buatTombolHapusPreview(wrapper, function () {
                        filesArray.splice(index, 1);
                        const dt = new DataTransfer();
                        filesArray.forEach(function (f) { dt.items.add(f); });
                        input.files = dt.files;
                        window.renderPreviewMultiUpload(input, filesArray, container, display, emptyText, onChange);
                        if (typeof onChange === 'function') onChange(filesArray);
                    });
                    container.appendChild(wrapper);
                };
                reader.readAsDataURL(file);
            });
            if (display) {
                if (filesArray.length) {
                    display.textContent = filesArray.length + ' foto siap diunggah';
                    display.style.color = '#333';
                } else {
                    display.textContent = emptyText || 'Belum ada foto dipilih';
                    display.style.color = '#b0b0b0';
                }
            }
        };

        window.pasangHapusSinglePreview = function (input, previewId, displayId, emptyText) {
            const preview = document.getElementById(previewId);
            if (!preview || !preview.parentNode) return;
            let wrap = document.getElementById(previewId + '-wrap');
            if (!wrap) {
                wrap = document.createElement('span');
                wrap.id = previewId + '-wrap';
                wrap.style.cssText = 'position:relative;display:inline-block;';
                preview.parentNode.insertBefore(wrap, preview);
                wrap.appendChild(preview);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.title = 'Hapus gambar';
                btn.setAttribute('aria-label', 'Hapus gambar');
                btn.innerHTML = '&times;';
                btn.style.cssText = 'position:absolute;top:-8px;right:-8px;width:24px;height:24px;border-radius:50%;border:none;background:#ef4444;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:700;line-height:1;box-shadow:0 2px 4px rgba(0,0,0,.25);padding:0;z-index:2;';
                btn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    input.value = '';
                    preview.removeAttribute('src');
                    preview.style.display = 'none';
                    btn.style.display = 'none';
                    const display = displayId ? document.getElementById(displayId) : null;
                    if (display) { display.textContent = emptyText || 'Pilih file...'; }
                });
                wrap.appendChild(btn);
            }
            wrap.style.display = 'inline-block';
            const removeBtn = wrap.querySelector('button');
            if (removeBtn) removeBtn.style.display = 'flex';
        };
    }
</script>
