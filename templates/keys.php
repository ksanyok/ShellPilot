<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="sp-wrap">
    <!-- Header -->
    <div class="sp-header">
        <div class="sp-header-left">
            <div class="sp-logo">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="4 17 10 11 4 5"/>
                    <line x1="12" y1="19" x2="20" y2="19"/>
                </svg>
            </div>
            <div>
                <h1 class="sp-header-title">SSH-ключи</h1>
                <p class="sp-header-subtitle">Генерация и управление ключами для SSH-подключений</p>
            </div>
        </div>
        <div class="sp-header-right">
            <span class="sp-badge sp-badge--accent">
                <span class="dashicons dashicons-admin-network"></span>
                Ключей: <span id="sp-keys-count">0</span>
            </span>
            <button class="sp-btn sp-btn--primary" id="sp-generate-key-btn">
                <span class="dashicons dashicons-plus-alt2"></span>
                Создать ключ
            </button>
        </div>
    </div>

    <!-- Notice -->
    <div class="sp-notice sp-notice--info">
        <span class="dashicons dashicons-info"></span>
        SSH-ключи позволяют безопасно подключаться к серверам без пароля. Создайте ключ, скачайте приватную часть для
        вашего SSH-клиента (PuTTY, Terminal, и т.д.), а публичную установите на сервер или передайте администратору.
    </div>

    <!-- Keys List -->
    <div class="sp-grid" id="sp-keys-list">
        <div class="sp-empty">
            <div class="sp-spinner" style="width: 32px; height: 32px; border-width: 3px;"></div>
            <p style="margin-top: 12px; color: var(--sp-text-muted);">Загрузка ключей...</p>
        </div>
    </div>

    <!-- Generate Modal -->
    <div class="sp-modal-overlay" id="sp-generate-modal">
        <div class="sp-modal">
            <div class="sp-modal-header">
                <h2 class="sp-modal-title">Создать SSH-ключ</h2>
                <button class="sp-modal-close" id="sp-modal-close">&times;</button>
            </div>
            <form id="sp-generate-form">
                <div class="sp-modal-body">
                    <div class="sp-form">
                        <div class="sp-form-group">
                            <label class="sp-form-label" for="sp-key-name">Название ключа *</label>
                            <input type="text" class="sp-form-input" id="sp-key-name" placeholder="Например: my-server-key" required>
                            <p class="sp-form-hint">Понятное имя для идентификации ключа</p>
                        </div>

                        <div class="sp-form-row">
                            <div class="sp-form-group">
                                <label class="sp-form-label" for="sp-key-type">Тип ключа</label>
                                <select class="sp-form-select" id="sp-key-type">
                                    <option value="rsa">RSA (совместимый)</option>
                                    <option value="ed25519">ED25519 (современный)</option>
                                </select>
                            </div>
                            <div class="sp-form-group" id="sp-bits-group">
                                <label class="sp-form-label" for="sp-key-bits">Размер (бит)</label>
                                <select class="sp-form-select" id="sp-key-bits">
                                    <option value="4096" selected>4096 (рекомендуется)</option>
                                    <option value="2048">2048</option>
                                </select>
                            </div>
                        </div>

                        <div class="sp-form-group">
                            <label class="sp-form-label" for="sp-key-passphrase">Пароль ключа (необязательно)</label>
                            <input type="password" class="sp-form-input" id="sp-key-passphrase" placeholder="Пароль для защиты ключа">
                            <p class="sp-form-hint">Дополнительная защита: потребуется ввод при каждом использовании ключа</p>
                        </div>
                    </div>
                </div>
                <div class="sp-modal-footer">
                    <button type="button" class="sp-btn" id="sp-modal-cancel">Отмена</button>
                    <button type="submit" class="sp-btn sp-btn--primary" id="sp-generate-submit">
                        <span class="dashicons dashicons-admin-network"></span>
                        Создать ключ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Key Detail Modal -->
    <div class="sp-modal-overlay" id="sp-key-detail-modal">
        <div class="sp-modal sp-modal--lg">
            <div class="sp-modal-header">
                <h2 class="sp-modal-title" id="sp-key-detail-title">SSH-ключ</h2>
                <button class="sp-modal-close" id="sp-key-detail-close">&times;</button>
            </div>
            <div class="sp-modal-body">
                <!-- Key info chips -->
                <div class="sp-key-info-bar" id="sp-key-detail-info"></div>

                <!-- Public Key -->
                <div class="sp-key-detail-section">
                    <div class="sp-key-detail-label">
                        Публичный ключ
                        <span class="sp-badge sp-badge--success" style="font-size:10px;padding:2px 8px;">public</span>
                    </div>
                    <div class="sp-copyable-field">
                        <textarea class="sp-copyable-textarea sp-copyable-textarea--lg" id="sp-key-detail-pubkey" readonly></textarea>
                        <button type="button" class="sp-copy-trigger" data-target="sp-key-detail-pubkey">
                            <span class="dashicons dashicons-clipboard" style="font-size:12px;width:12px;height:12px;"></span>
                            Копировать
                        </button>
                    </div>
                </div>

                <!-- Private Key -->
                <div class="sp-key-detail-section">
                    <div class="sp-key-detail-label">
                        Приватный ключ
                        <span class="sp-badge" style="font-size:10px;padding:2px 8px;color:var(--sp-red);border-color:rgba(248,81,73,0.25);background:var(--sp-red-glow);">private</span>
                    </div>
                    <div class="sp-copyable-field" id="sp-key-detail-privkey-wrap">
                        <textarea class="sp-copyable-textarea sp-copyable-textarea--lg" id="sp-key-detail-privkey" readonly placeholder="Загрузка..."></textarea>
                        <button type="button" class="sp-copy-trigger" data-target="sp-key-detail-privkey">
                            <span class="dashicons dashicons-clipboard" style="font-size:12px;width:12px;height:12px;"></span>
                            Копировать
                        </button>
                    </div>
                </div>

                <!-- Fingerprint -->
                <div class="sp-key-detail-section">
                    <div class="sp-key-detail-label">Отпечаток (Fingerprint)</div>
                    <div class="sp-copyable-field">
                        <textarea class="sp-copyable-textarea sp-copyable-textarea--sm" id="sp-key-detail-fingerprint" readonly></textarea>
                        <button type="button" class="sp-copy-trigger" data-target="sp-key-detail-fingerprint">
                            <span class="dashicons dashicons-clipboard" style="font-size:12px;width:12px;height:12px;"></span>
                            Копировать
                        </button>
                    </div>
                </div>

                <!-- SSH Command -->
                <div class="sp-key-detail-section">
                    <div class="sp-key-detail-label">SSH-команда подключения</div>
                    <div class="sp-copyable-field">
                        <textarea class="sp-copyable-textarea sp-copyable-textarea--sm" id="sp-key-detail-ssh-cmd" readonly placeholder="Загрузка..."></textarea>
                        <button type="button" class="sp-copy-trigger" data-target="sp-key-detail-ssh-cmd">
                            <span class="dashicons dashicons-clipboard" style="font-size:12px;width:12px;height:12px;"></span>
                            Копировать
                        </button>
                    </div>
                    <div id="sp-key-detail-ssh-connections" style="margin-top:10px;"></div>
                </div>

                <!-- Actions grid -->
                <div class="sp-key-detail-actions">
                    <button type="button" class="sp-key-detail-action" id="sp-detail-download-private">
                        <span class="sp-action-icon sp-action-icon--blue">
                            <span class="dashicons dashicons-download"></span>
                        </span>
                        <span class="sp-key-detail-action-text">
                            Скачать приватный
                            <small>Для вашего SSH-клиента</small>
                        </span>
                    </button>
                    <button type="button" class="sp-key-detail-action" id="sp-detail-download-public">
                        <span class="sp-action-icon sp-action-icon--green">
                            <span class="dashicons dashicons-download"></span>
                        </span>
                        <span class="sp-key-detail-action-text">
                            Скачать публичный
                            <small>Для установки на сервер</small>
                        </span>
                    </button>
                    <button type="button" class="sp-key-detail-action" id="sp-detail-install">
                        <span class="sp-action-icon sp-action-icon--purple">
                            <span class="dashicons dashicons-admin-tools"></span>
                        </span>
                        <span class="sp-key-detail-action-text">
                            Установить на сервер
                            <small>Добавить в authorized_keys</small>
                        </span>
                    </button>
                    <button type="button" class="sp-key-detail-action" id="sp-detail-delete" style="border-color: rgba(248,81,73,0.15);">
                        <span class="sp-action-icon sp-action-icon--red">
                            <span class="dashicons dashicons-trash"></span>
                        </span>
                        <span class="sp-key-detail-action-text">
                            Удалить ключ
                            <small>Безвозвратное удаление</small>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="sp-footer">
        ShellPilot v<?php echo esc_html( SHELLPILOT_VERSION ); ?> · Разработано <a href="https://buyreadysite.com" target="_blank" rel="noopener noreferrer">BuyReadySite.com</a>
    </div>
</div>
