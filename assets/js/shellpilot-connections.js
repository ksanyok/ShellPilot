/**
 * ShellPilot Connections JS
 * Developer: BuyReadySite.com
 */
(function($) {
    'use strict';

    const Connections = {
        init() {
            this.bindEvents();
            this.loadConnections();
        },

        bindEvents() {
            $('#sp-add-connection-btn').on('click', () => this.openModal());
            $('#sp-conn-modal-close, #sp-conn-modal-cancel').on('click', () => this.closeModal());
            $('#sp-conn-form').on('submit', (e) => {
                e.preventDefault();
                this.saveConnection();
            });
            $('#sp-conn-auth-type').on('change', function() {
                if ($(this).val() === 'key') {
                    $('#sp-conn-password-group').hide();
                    $('#sp-conn-key-group').show();
                } else {
                    $('#sp-conn-password-group').show();
                    $('#sp-conn-key-group').hide();
                }
            });
            $('.sp-modal-overlay').on('click', function(e) {
                if (e.target === this) Connections.closeModal();
            });
        },

        async loadConnections() {
            try {
                const response = await $.post(shellpilotConn.ajaxUrl, {
                    action: 'shellpilot_get_connections',
                    nonce: shellpilotConn.nonce,
                });
                if (response.success) {
                    this.renderConnections(response.data);
                }
            } catch (e) {
                console.error('Failed to load connections:', e);
            }
        },

        renderConnections(connections) {
            const $container = $('#sp-connections-list');
            $container.empty();

            if (!connections || connections.length === 0) {
                $container.html(
                    '<div class="sp-empty">' +
                    '<div class="sp-empty-icon">🖥️</div>' +
                    '<h3 class="sp-empty-title">Нет сохранённых подключений</h3>' +
                    '<p class="sp-empty-text">Добавьте SSH-подключение для быстрого доступа к удалённым серверам.</p>' +
                    '<button class="sp-btn sp-btn--primary sp-btn--lg" id="sp-empty-add-conn">' +
                    '<span class="dashicons dashicons-plus-alt2"></span> Добавить подключение</button>' +
                    '</div>'
                );
                $('#sp-empty-add-conn').on('click', () => this.openModal());
                return;
            }

            connections.forEach(conn => {
                const authLabel = conn.auth_type === 'key' ? '🔑 SSH-ключ' : '🔒 Пароль';
                const card = $(
                    '<div class="sp-conn-card">' +
                    '  <div class="sp-conn-card-header">' +
                    '    <div style="display:flex;align-items:center;gap:12px">' +
                    '      <div class="sp-conn-icon"><span class="dashicons dashicons-cloud"></span></div>' +
                    '      <div>' +
                    '        <h3 class="sp-conn-name">' + this.esc(conn.name) + '</h3>' +
                    '      </div>' +
                    '    </div>' +
                    '  </div>' +
                    '  <div class="sp-conn-details">' +
                    '    <div class="sp-conn-detail">' +
                    '      <span class="sp-conn-detail-label">Хост</span>' +
                    '      <span class="sp-conn-detail-value">' + this.esc(conn.host) + ':' + conn.port + '</span>' +
                    '    </div>' +
                    '    <div class="sp-conn-detail">' +
                    '      <span class="sp-conn-detail-label">Пользователь</span>' +
                    '      <span class="sp-conn-detail-value">' + this.esc(conn.username) + '</span>' +
                    '    </div>' +
                    '    <div class="sp-conn-detail">' +
                    '      <span class="sp-conn-detail-label">Авторизация</span>' +
                    '      <span class="sp-conn-detail-value">' + authLabel + '</span>' +
                    '    </div>' +
                    '  </div>' +
                    '  <div class="sp-conn-actions">' +
                    '    <button class="sp-btn sp-btn--primary sp-btn--sm sp-test-conn" data-id="' + conn.id + '">' +
                    '      <span class="dashicons dashicons-yes-alt"></span> Тест</button>' +
                    '    <a href="' + this.esc(window.location.href.split('?')[0]) + '?page=shellpilot&conn=' + conn.id + '" class="sp-btn sp-btn--accent sp-btn--sm">' +
                    '      <span class="dashicons dashicons-admin-generic"></span> Открыть в терминале</a>' +
                    '    <button class="sp-btn sp-btn--danger sp-btn--sm sp-delete-conn" data-id="' + conn.id + '" data-name="' + this.esc(conn.name) + '">' +
                    '      <span class="dashicons dashicons-trash"></span></button>' +
                    '  </div>' +
                    '</div>'
                );
                $container.append(card);
            });

            $('.sp-test-conn').on('click', function() {
                Connections.testConnection($(this).data('id'), $(this));
            });
            $('.sp-delete-conn').on('click', function() {
                Connections.deleteConnection($(this).data('id'), $(this).data('name'));
            });
        },

        openModal(connData) {
            $('#sp-conn-form')[0].reset();
            $('#sp-conn-id').val('');
            $('#sp-conn-password-group').show();
            $('#sp-conn-key-group').hide();
            if (connData) {
                $('#sp-conn-id').val(connData.id);
                $('#sp-conn-name').val(connData.name);
                $('#sp-conn-host').val(connData.host);
                $('#sp-conn-port').val(connData.port);
                $('#sp-conn-username').val(connData.username);
                $('#sp-conn-auth-type').val(connData.auth_type).trigger('change');
            }
            $('#sp-conn-modal').addClass('active');
            $('#sp-conn-name').focus();
        },

        closeModal() {
            $('#sp-conn-modal').removeClass('active');
        },

        async saveConnection() {
            const $btn = $('#sp-conn-submit');
            const btnText = $btn.html();
            $btn.prop('disabled', true).html('<span class="sp-spinner"></span> Сохранение...');

            const data = {
                action: 'shellpilot_save_connection',
                nonce: shellpilotConn.nonce,
                conn_id: $('#sp-conn-id').val(),
                name: $('#sp-conn-name').val(),
                host: $('#sp-conn-host').val(),
                port: $('#sp-conn-port').val() || 22,
                username: $('#sp-conn-username').val(),
                auth_type: $('#sp-conn-auth-type').val(),
                password: $('#sp-conn-password').val(),
                key_id: $('#sp-conn-key-id').val(),
            };

            try {
                const response = await $.post(shellpilotConn.ajaxUrl, data);
                if (response.success) {
                    this.closeModal();
                    this.loadConnections();
                    this.showToast('Подключение сохранено!');
                } else {
                    alert('Ошибка: ' + response.data);
                }
            } catch (e) {
                alert('Ошибка сохранения');
            }

            $btn.prop('disabled', false).html(btnText);
        },

        async testConnection(connId, $btn) {
            const btnText = $btn.html();
            $btn.prop('disabled', true).html('<span class="sp-spinner"></span>');

            try {
                const response = await $.post(shellpilotConn.ajaxUrl, {
                    action: 'shellpilot_test_connection',
                    nonce: shellpilotConn.nonce,
                    connection_id: connId,
                });
                if (response.success && response.data.success) {
                    $btn.html('<span class="dashicons dashicons-yes"></span> OK').css('color', 'var(--sp-green)');
                    this.showToast('Подключение успешно! ' + response.data.output);
                } else {
                    $btn.html('<span class="dashicons dashicons-no"></span> Ошибка').css('color', 'var(--sp-red)');
                    alert('Ошибка подключения: ' + (response.data?.output || response.data));
                }
            } catch (e) {
                $btn.html('<span class="dashicons dashicons-no"></span>').css('color', 'var(--sp-red)');
                alert('Ошибка соединения');
            }

            setTimeout(() => {
                $btn.prop('disabled', false).html(btnText).css('color', '');
            }, 3000);
        },

        async deleteConnection(connId, name) {
            if (!confirm('Удалить подключение "' + name + '"?')) return;

            try {
                const response = await $.post(shellpilotConn.ajaxUrl, {
                    action: 'shellpilot_delete_connection',
                    nonce: shellpilotConn.nonce,
                    conn_id: connId,
                });
                if (response.success) {
                    this.loadConnections();
                    this.showToast('Подключение удалено');
                }
            } catch (e) {
                alert('Ошибка удаления');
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
        if ($('#sp-connections-list').length) {
            Connections.init();
        }
    });

})(jQuery);
