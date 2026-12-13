{{--
    Partial TinyMCE — konfigurasi sama dengan modul Berita.
    Parameter:
      $editorSelector   (wajib) selector textarea, mis. '#deskripsi_katalog'
      $editorUploadUrl  (opsional) URL endpoint upload gambar TinyMCE
      $editorHeight     (opsional) tinggi editor desktop, default 500
--}}
@php
    $editorSelector = $editorSelector ?? '';
    $editorUploadUrl = $editorUploadUrl ?? null;
    $editorHeight = $editorHeight ?? 500;
@endphp

<style>
    .tox-tinymce {
        max-width: 100% !important;
        border-radius: 15px !important;
        box-sizing: border-box !important;
    }

    .tox .tox-toolbar-overlord,
    .tox .tox-toolbar__overflow,
    .tox .tox-toolbar__primary {
        max-width: 100% !important;
    }

    @media (max-width: 640px) {
        .tox-tinymce {
            width: 100% !important;
            margin: 0 auto !important;
        }
        .tox .tox-toolbar-overlord {
            overflow-x: auto !important;
        }
        .tox .tox-toolbar__primary {
            flex-wrap: nowrap !important;
        }
        .tox .tox-edit-area__iframe {
            width: 100% !important;
        }
    }
</style>

<script src="https://cdn.tiny.cloud/1/bno1xwfvj9ifgx0new4nfkoog2p1u3wspabzqvi32jmqbwdh/tinymce/8/tinymce.min.js"
    referrerpolicy="origin"></script>

<script>
(function () {
    const selector = @json($editorSelector);
    const uploadUrl = @json($editorUploadUrl);
    const desktopHeight = @json($editorHeight);

    if (!selector) {
        return;
    }

    const isMobile = window.matchMedia('(max-width: 640px)').matches;

    const config = {
        selector: selector,
        ui_container: 'body',
        height: isMobile ? 420 : desktopHeight,
        menubar: isMobile ? false : 'file edit view insert format table tools',
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'media', 'table', 'charmap', 'preview',
            'searchreplace', 'visualblocks', 'fullscreen', 'insertdatetime', 'wordcount'
        ],
        toolbar: isMobile
            ? 'undo redo | bold italic underline | bullist numlist | link image | removeformat'
            : [
                'undo redo | blocks fontfamily fontsize',
                '| bold italic underline strikethrough',
                '| forecolor backcolor',
                '| alignleft aligncenter alignright alignjustify',
                '| bullist numlist',
                '| outdent indent',
                '| link image media',
                '| table',
                '| charmap',
                '| removeformat',
                '| fullscreen preview'
            ].join(' '),

        setup: function (editor) {
            editor.on('change keyup NodeChange', function () {
                editor.save();
            });
        },

        automatic_uploads: true,
        image_title: true,

        font_family_formats:
            'Arial=arial,helvetica,sans-serif;' +
            'Calibri=calibri,sans-serif;' +
            'Cambria=cambria,serif;' +
            'Times New Roman=times new roman,times;' +
            'Georgia=georgia,serif;' +
            'Poppins=Poppins,sans-serif',
        fontsize_formats:
            '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 28pt 32pt 36pt 48pt 72pt',
        toolbar_mode: 'sliding',
        branding: false,
        content_style: "body { font-family: Poppins, sans-serif; font-size:14px; line-height:1.8; }",
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        valid_elements: '*[*]',
        extended_valid_elements: 'img[class|src|border=0|alt|title|width|height|style|data-mce-src|data-mce-json]',
        image_advtab: true
    };

    if (uploadUrl) {
        config.images_upload_handler = (blobInfo) => new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', uploadUrl);

            const metaToken = document.querySelector('meta[name="csrf-token"]');
            if (!metaToken) {
                return reject('Meta tag CSRF token tidak ditemukan!');
            }
            xhr.setRequestHeader('X-CSRF-TOKEN', metaToken.content);

            xhr.onload = function () {
                if (xhr.status < 200 || xhr.status >= 300) {
                    return reject('HTTP Error: ' + xhr.status);
                }
                try {
                    const json = JSON.parse(xhr.responseText);
                    if (!json || typeof json.location !== 'string') {
                        return reject('Response JSON tidak valid');
                    }
                    resolve(json.location);
                } catch (e) {
                    reject('Gagal menguraikan JSON dari server');
                }
            };

            xhr.onerror = function () {
                reject('Gagal mengunggah gambar karena kesalahan koneksi.');
            };

            const formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());
            xhr.send(formData);
        });
    }

    function initEditor() {
        tinymce.init(config);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEditor);
    } else {
        initEditor();
    }
})();
</script>
