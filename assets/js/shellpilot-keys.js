/**
 * ShellPilot Keys Management JS — v2.0 Modern Redesign
 * Developer: BuyReadySite.com
 */
(function($) {
    'use strict';

    const Keys = {
        currentKey: null,

        init() {
            this.bindEvents();
            this.loadKeys();
        },

        bindEvents() {
            $('#sp-generate-key-btn').on('click', () => this.openGenerateModal());
            $('#sp-modal-close, #sp-modal-cancel').on('click', () => this.closeGenerateModal());
            $('#sp-generate-form').on('submit', (e) => {
                e.preventDefault();
                this.generateKey();
            });
            $('#sp-key-type').on('change', function() {
                $('#sp-bits-group').toggle($(this).val() !== 'ed25519');
            });

            // Key detail modal
            $('#sp-key-detail-close').on('click', () => this.closeDetailModal());
            $('#sp-detail-download-private').on('click', () => this.downloadKey(this.currentKey?.id, 'private'));
            $('#sp-detail-download-public').on('click', () => this.downloadKey(this.currentKey?.id, 'public'));
            $('#sp-detail-install').on('click', () => this.installKey(this.currentKey?.id));
            $('#sp-detail-delete').on('click', () => this.deleteKey(this.currentKey?.id, this.currentKey?.name));

            // Copy triggers
            $(document).on('click', '.sp-copy-trigger', function() {
                const targetId = $(this).data('target');
                const text = $('#' + targetId).val();
                Keys.copyToClipboard(text, $(this));
            });

            // Close modals on overlay click
            $('.sp-modal-overlay').on('click', function(e) {
                if (e.target === this) {
                    $(this).removeClass('active');
                }
            });
        },

        async loadKeys() {
            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, {
                    action: 'shellpilot_get_keys',
                    nonce: shellpilotKeys.nonce,
                });
                if (response.success) {
                    this.renderKeys(response.data);
                }
            } catch (e) {
                console.error('Failed to load keys:', e);
            }
        },

        renderKeys(keys) {
            const $container = $('#sp-keys-list');
            $container.empty();

            if (!keys || keys.length === 0) {
                $container.html(
                    '<div class="sp-empty">' +
                    '<div class="sp-empty-icon">🔑</div>' +
                    '<h3 class="sp-empty-title">Нет SSH-ключей</h3>' +
                    '<p class="sp-empty-text">Создайте ваш первый SSH-ключ для безопасного подключения к серверам.</p>' +
                    '<button class="sp-btn sp-btn--primary sp-btn--lg" id="sp-empty-generate">' +
                    '<span class="dashicons dashicons-plus-alt2"></span> Создать ключ</button>' +
                    '</div>'
                );
                $('#sp-empty-generate').on('click', () => this.openGenerateModal());
                $('#sp-keys-count').text('0');
                return;
            }

            keys.forEach(key => {
                const isEd = key.type === 'ed25519';
                const iconClass = isEd ? 'sp-key-row-icon--ed25519' : 'sp-key-row-icon--rsa';
                const typeLabel = isEd ? 'ED25519' : 'RSA ' + key.bits + ' bit';
                const lockIcon = key.has_pass ? '🔒' : '🔓';

                const $row = $(
                    '<div class="sp-key-row" data-key-id="' + this.esc(key.id) + '">' +
                    '  <div class="sp-key-row-icon ' + iconClass + '">' +
                    '    <span class="dashicons dashicons-admin-network"></span>' +
                    '  </div>' +
                    '  <div class="sp-key-row-info">' +
                    '    <div class="sp-key-row-name">' + this.esc(key.name) + '</div>' +
                    '    <div class="sp-key-row-meta">' +
                    '      <span class="sp-badge sp-badge--' + (isEd ? 'purple' : 'accent') + '">' + typeLabel + '</span>' +
                    '      <span>' + lockIcon + ' ' + (key.has_pass ? 'Passphrase' : 'No passphrase') + '</span>' +
                    '      <span class="sp-sep">·</span>' +
                    '      <span>' + this.esc(key.created) + '</span>' +
                    '    </div>' +
                    '  </div>' +
                    '  <div class="sp-key-row-actions">' +
                    '    <button class="sp-btn sp-btn--accent sp-btn--xs sp-quick-copy" data-pubkey="' + this.esc(key.public_key) + '" title="Копировать публичный ключ">' +
                    '      <span class="dashicons dashicons-clipboard"></span></button>' +
                    '    <button class="sp-btn sp-btn--danger sp-btn--xs sp-quick-delete" data-id="' + this.esc(key.id) + '" data-name="' + this.esc(key.name) + '" title="Удалить">' +
                    '      <span class="dashicons dashicons-trash"></span></button>' +
                    '  </div>' +
                    '</div>'
                );

                // Store key data for the detail modal
                $row.data('keyData', key);

                $container.append($row);
            });

            // Click row to open detail (except buttons)
            $container.on('click', '.sp-key-row', function(e) {
                if ($(e.target).closest('.sp-key-row-actions').length) return;
                const keyData = $(this).data('keyData');
                Keys.openDetailModal(keyData);
            });

            // Quick actions
            $container.on('click', '.sp-quick-copy', function(e) {
                e.stopPropagation();
                Keys.copyToClipboard($(this).data('pubkey'), $(this));
            });
            $container.on('click', '.sp-quick-delete', function(e) {
                e.stopPropagation();
                Keys.deleteKey($(this).data('id'), $(this).data('name'));
            });

            $('#sp-keys-count').text(keys.length);
        },

        openDetailModal(key) {
            this.currentKey = key;
            const isEd = key.type === 'ed25519';
            const typeLabel = isEd ? 'ED25519' : 'RSA ' + key.bits + ' bit';

            $('#sp-key-detail-title').text(key.name);
            $('#sp-key-detail-pubkey').val(key.public_key);
            $('#sp-key-detail-fingerprint').val(key.fingerprint);
            $('#sp-key-detail-privkey').val('Загрузка...');
            $('#sp-key-detail-ssh-cmd').val('Загрузка...');
            $('#sp-key-detail-ssh-connections').empty();

            // Info chips
            $('#sp-key-detail-info').html(
                '<div class="sp-key-info-chip"><strong>Тип:</strong> ' + typeLabel + '</div>' +
                '<div class="sp-key-info-chip"><strong>Пароль:</strong> ' + (key.has_pass ? 'Да' : 'Нет') + '</div>' +
                '<div class="sp-key-info-chip"><strong>Создан:</strong> ' + this.esc(key.created) + '</div>'
            );

            $('#sp-key-detail-modal').addClass('active');

            // Fetch private key and SSH command
            this.loadKeyDetail(key.id);
        },

        async loadKeyDetail(keyId) {
            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, {
                    action: 'shellpilot_get_key_detail',
                    nonce: shellpilotKeys.nonce,
                    key_id: keyId,
                });
                if (response.success && response.data) {
                    const d = response.data;
                    $('#sp-key-detail-privkey').val(d.private_key || 'Файл приватного ключа не найден');
                    $('#sp-key-detail-ssh-cmd').val(d.ssh_generic || '');

                    // Show connections using this key
                    if (d.ssh_commands && d.ssh_commands.length > 0) {
                        let html = '<div class="sp-form-hint" style="margin-top:6px;"><strong>Подключения с этим ключом:</strong></div>';
                        d.ssh_commands.forEach((c, i) => {
                            const fieldId = 'sp-conn-ssh-cmd-' + i;
                            html += '<div class="sp-copyable-field" style="margin-top:6px;">' +
                                '<textarea class="sp-copyable-textarea sp-copyable-textarea--sm" id="' + fieldId + '" readonly>' + this.esc(c.command) + '</textarea>' +
                                '<button type="button" class="sp-copy-trigger" data-target="' + fieldId + '">' +
                                '<span class="dashicons dashicons-clipboard" style="font-size:12px;width:12px;height:12px;"></span> ' + this.esc(c.name) +
                                '</button></div>';
                        });
                        $('#sp-key-detail-ssh-connections').html(html);
                    }
                }
            } catch (e) {
                $('#sp-key-detail-privkey').val('Ошибка загрузки');
                $('#sp-key-detail-ssh-cmd').val('Ошибка загрузки');
            }
        },

        closeDetailModal() {
            $('#sp-key-detail-modal').removeClass('active');
            this.currentKey = null;
        },

        openGenerateModal() {
            $('#sp-generate-modal').addClass('active');
            $('#sp-key-name').focus();
        },

        closeGenerateModal() {
            $('#sp-generate-modal').removeClass('active');
            $('#sp-generate-form')[0].reset();
            $('#sp-bits-group').show();
        },

        async generateKey() {
            const $btn = $('#sp-generate-submit');
            const btnText = $btn.html();
            $btn.prop('disabled', true).html('<span class="sp-spinner"></span> Генерация...');

            const data = {
                action: 'shellpilot_generate_key',
                nonce: shellpilotKeys.nonce,
                name: $('#sp-key-name').val(),
                type: $('#sp-key-type').val(),
                bits: $('#sp-key-bits').val(),
                passphrase: $('#sp-key-passphrase').val(),
            };

            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, data);
                if (response.success) {
                    this.closeGenerateModal();
                    this.loadKeys();
                    this.showToast('Ключ "' + response.data.name + '" успешно создан!');
                } else {
                    alert('Ошибка: ' + (response.data || 'Не удалось создать ключ'));
                }
            } catch (e) {
                alert('Ошибка соединения');
            }

            $btn.prop('disabled', false).html(btnText);
        },

        async downloadKey(keyId, type) {
            if (!keyId) return;
            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, {
                    action: 'shellpilot_download_key',
                    nonce: shellpilotKeys.nonce,
                    key_id: keyId,
                    key_type: type,
                });
                if (response.success) {
                    const blob = new Blob([response.data.content], { type: 'text/plain' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = response.data.filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                    this.showToast('Файл ' + response.data.filename + ' скачан');
                } else {
                    alert('Ошибка: ' + response.data);
                }
            } catch (e) {
                alert('Ошибка скачивания');
            }
        },

        async installKey(keyId) {
            if (!keyId) return;
            if (!confirm('Установить публичный ключ в authorized_keys на этом сервере?')) return;

            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, {
                    action: 'shellpilot_install_key',
                    nonce: shellpilotKeys.nonce,
                    key_id: keyId,
                });
                if (response.success) {
                    this.showToast(response.data.message);
                } else {
                    alert('Ошибка: ' + response.data);
                }
            } catch (e) {
                alert('Ошибка установки ключа');
            }
        },

        async deleteKey(keyId, keyName) {
            if (!keyId) return;
            if (!confirm('Удалить ключ "' + keyName + '"? Это действие необратимо.')) return;

            try {
                const response = await $.post(shellpilotKeys.ajaxUrl, {
                    action: 'shellpilot_delete_key',
                    nonce: shellpilotKeys.nonce,
                    key_id: keyId,
                });
                if (response.success) {
                    this.closeDetailModal();
                    this.loadKeys();
                    this.showToast('Ключ удалён');
                } else {
                    alert('Ошибка: ' + response.data);
                }
            } catch (e) {
                alert('Ошибка удаления');
            }
        },

        copyToClipboard(text, $trigger) {
            if (!text) return;
            const doCopy = () => {
                if ($trigger && $trigger.length) {
                    const orig = $trigger.html();
                    $trigger.addClass('copied').html(
                        '<span class="dashicons dashicons-yes" style="font-size:12px;width:12px;height:12px;"></span> Скопировано'
                    );
                    setTimeout(() => $trigger.removeClass('copied').html(orig), 2000);
                }
                this.showToast('Скопировано в буфер обмена!');
            };

            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(doCopy);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                doCopy();
            }
        },

        showToast(message) {
            const $toast = $('<div class="sp-toast">').text(message);
            $('body').append($toast);
            setTimeout(() => $toast.fadeOut(300, () => $toast.remove()), 3000);
        },

        esc(str) {
            if (!str) return '';
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    };

    $(document).ready(() => {
        if ($('#sp-keys-list').length) {
            Keys.init();
        }
    });

})(jQuery);
