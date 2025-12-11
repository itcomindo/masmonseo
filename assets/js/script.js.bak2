jQuery(document).ready(function ($) {

    // --- VARIABLES ---
    var postTypeSelect = $('#masmon_post_type');
    var catContainer = $('#category-container');
    var catList = $('#category-list');
    var tagContainer = $('#tag-container');
    var btnStart = $('#btn-start');

    // --- 1. CORE LOGIC (Post Type & Validasi) ---

    // Load Categories & Tags Support
    postTypeSelect.on('change', function () {
        var pt = $(this).val();
        catList.html('<p class="description">Loading categories...</p>');

        $.post(ajaxurl, {
            action: 'masmonseo_get_terms',
            post_type: pt
        }, function (response) {
            if (response.success) {
                if (response.data.has_terms) {
                    catList.html(response.data.html);
                    catContainer.removeClass('hidden');
                } else {
                    catList.html('<p class="description">Tidak ada kategori.</p>');
                    catContainer.show();
                }

                if (response.data.supports_tags) {
                    tagContainer.removeClass('hidden');
                } else {
                    tagContainer.addClass('hidden');
                }

                // Trigger check validation again after ajax load
                checkRequired();
            }
        });
    });

    // Auto trigger on load
    postTypeSelect.trigger('change');

    // Media Uploader
    var frame;
    $('#select-images-btn').on('click', function (e) {
        e.preventDefault();
        if (frame) { frame.open(); return; }
        frame = wp.media({ title: 'Pilih Gambar', button: { text: 'Gunakan' }, multiple: true });
        frame.on('select', function () {
            var attachment_ids = [];
            var html = '';
            var selection = frame.state().get('selection');
            selection.map(function (attachment) {
                attachment = attachment.toJSON();
                attachment_ids.push(attachment.id);
                html += '<img src="' + attachment.url + '" title="' + attachment.title + '" />';
            });
            $('#masmon_featured_images').val(attachment_ids.join(','));
            $('#image-preview-container').html(html);
        });
        frame.open();
    });

    // Validasi Tombol Start
    function checkRequired() {
        var pt = $('#masmon_post_type').val();
        var loop = $('#masmon_target_loop').val();
        var title = $('#masmon_title').val();

        if (pt && loop && title) {
            btnStart.prop('disabled', false);
        } else {
            btnStart.prop('disabled', true);
        }
    }
    $('input, textarea, select').on('input change', checkRequired);


    // --- 2. CONFIG MANAGER LOGIC (NEW) ---

    // A. SAVE Config
    $('#btn-save-config').on('click', function (e) {
        e.preventDefault();
        var name = $('#masmon_config_name').val();
        if (!name) { alert('Masukkan nama konfigurasi!'); return; }

        // Ambil isi TinyMCE Editor
        var contentVal = '';
        if (typeof tinymce !== 'undefined' && tinymce.get('masmon_content')) {
            contentVal = tinymce.get('masmon_content').getContent();
        } else {
            contentVal = $('#masmon_content').val();
        }

        // Ambil Kategori yang tercentang
        var checkedCats = {};
        $('input[name^="masmon_categories"]:checked').each(function () {
            var taxName = $(this).attr('name'); // masmon_categories[category][]
            if (!checkedCats[taxName]) checkedCats[taxName] = [];
            checkedCats[taxName].push($(this).val());
        });

        var data = {
            action: 'masmonseo_config',
            _nonce: $('#_wpnonce').val(),
            mode: 'save',
            config_name: name,
            post_type: $('#masmon_post_type').val(),
            title: $('#masmon_title').val(),
            content: contentVal,
            target_loop: $('#masmon_target_loop').val(),
            acf_map: $('#masmon_acf_map').val(),
            images: $('#masmon_featured_images').val(),
            auto_tags: $('#masmon_create_tags').is(':checked') ? 1 : 0,
            categories: checkedCats
        };

        var btn = $(this);
        btn.text('Saving...').prop('disabled', true);

        $.post(ajaxurl, data, function (res) {
            btn.text('Save').prop('disabled', false);
            if (res.success) {
                alert(res.data.message);
                updatePresetList(res.data.presets);
            } else {
                alert(res.data);
            }
        });
    });

    // B. LOAD Config
    $('#btn-load-config').on('click', function (e) {
        e.preventDefault();
        var name = $('#masmon_preset_list').val();
        if (!name) return;

        var btn = $(this);
        btn.prop('disabled', true);

        $.post(ajaxurl, {
            action: 'masmonseo_config',
            _nonce: $('#_wpnonce').val(),
            mode: 'load',
            config_name: name
        }, function (res) {
            btn.prop('disabled', false);
            if (res.success) {
                var d = res.data;

                // 1. Populate Basic Fields
                $('#masmon_title').val(d.title);
                $('#masmon_target_loop').val(d.target_loop);
                $('#masmon_acf_map').val(d.acf_map);
                $('#masmon_featured_images').val(d.images);
                $('#masmon_config_name').val(name); // Auto isi nama config agar mudah update

                // 2. Populate Editor
                if (typeof tinymce !== 'undefined' && tinymce.get('masmon_content')) {
                    tinymce.get('masmon_content').setContent(d.content);
                } else {
                    $('#masmon_content').val(d.content);
                }

                // 3. Populate Checkboxes (Tags)
                if (d.auto_tags == 1) {
                    $('#masmon_create_tags').prop('checked', true);
                } else {
                    $('#masmon_create_tags').prop('checked', false);
                }

                // 4. Handle Post Type & Categories (Complex)
                // Kita harus ubah post type dulu, tunggu AJAX kategori selesai, baru centang kategori
                $('#masmon_post_type').val(d.post_type).trigger('change');

                // Gunakan listener 'ajaxComplete' global atau timeout simpel untuk menunggu kategori load
                // Cara lebih aman: Override fungsi change handler untuk menerima callback, tapi untuk simpel kita pakai timeout
                // karena AJAX post type change berjalan.
                setTimeout(function () {
                    // Reset checkbox dulu
                    $('input[name^="masmon_categories"]').prop('checked', false);

                    if (d.categories) {
                        $.each(d.categories, function (key, valArr) {
                            // key format: masmon_categories[category][]
                            // valArr: ["1", "5"]
                            if (Array.isArray(valArr)) {
                                valArr.forEach(function (termId) {
                                    $('input[name="' + key + '"][value="' + termId + '"]').prop('checked', true);
                                });
                            }
                        });
                    }

                    // Render Image Preview
                    renderImagePreview(d.images);

                    checkRequired(); // Update tombol start
                }, 1500); // Tunggu 1.5 detik asumsi ajax kategori selesai

            } else {
                alert(res.data);
            }
        });
    });

    // C. DELETE Config
    $('#btn-delete-config').on('click', function (e) {
        e.preventDefault();
        var name = $('#masmon_preset_list').val();
        if (!name) return;
        if (!confirm('Yakin hapus konfigurasi "' + name + '"?')) return;

        $.post(ajaxurl, {
            action: 'masmonseo_config',
            _nonce: $('#_wpnonce').val(),
            mode: 'delete',
            config_name: name
        }, function (res) {
            if (res.success) {
                alert(res.data.message);
                updatePresetList(res.data.presets);
                $('#masmon_config_name').val('');
            }
        });
    });

    // Helper: Update Dropdown List
    function updatePresetList(keys) {
        var $el = $('#masmon_preset_list');
        $el.empty();
        $el.append('<option value="">-- Pilih Konfigurasi --</option>');
        keys.forEach(function (k) {
            $el.append('<option value="' + k + '">' + k + '</option>');
        });
    }

    // Helper: Render Preview Image from IDs
    function renderImagePreview(idsStr) {
        var container = $('#image-preview-container');
        container.empty();
        if (!idsStr) return;

        var ids = idsStr.split(',');
        // Kita tidak bisa ambil URL dari ID tanpa ajax ke WP, 
        // tapi untuk UX simple, kita tampilkan jumlah gambar saja atau placeholder.
        // Agar sempurna kita harus request detail attachment, tapi itu memperberat.
        // Solusi visual: Tampilkan teks jumlah gambar terpilih.
        if (ids.length > 0) {
            container.html('<p style="color:#2271b1; font-weight:bold;">' + ids.length + ' Gambar terpilih dan tersimpan di konfigurasi (Preview visual reset, tapi data aman).</p>');
        }
    }

});