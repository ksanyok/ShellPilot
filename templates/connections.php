<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$keys = ShellPilot_Keys::get_all_keys();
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
                <h1 class="sp-header-title">Подключения</h1>
                <p class="sp-header-subtitle">Управление SSH-подключениями к удалённым серверам</p>
            </div>
        </div>
        <div class="sp-header-right">
            <button class="sp-btn sp-btn--primary" id="sp-add-connection-btn">
                <span class="dashicons dashicons-plus-alt2"></span>
                Добавить подключение
            </button>
        </div>
    </div>

    <!-- Notice -->
    <div class="sp-notice sp-notice--warning">
        <span class="dashicons dashicons-warning"></span>
        Для подключения по паролю на сервере должен быть установлен <code>sshpass</code>.
        Рекомендуется использовать SSH-ключи — это безопаснее и удобнее.
    </div>

    <!-- Connections Grid -->
    <div class="sp-grid sp-grid--3" id="sp-connections-list">
        <div class="sp-empty">
            <div class="sp-spinner" style="width: 32px; height: 32px; border-width: 3px;"></div>
            <p style="margin-top: 12px; color: var(--sp-text-muted);">Загрузка подключений...</p>
        </div>
    </div>

    <!-- Connection Modal -->
    <div class="sp-modal-overlay" id="sp-conn-modal">
        <div class="sp-modal">
            <div class="sp-modal-header">
                <h2 class="sp-modal-title">SSH-подключение</h2>
                <button class="sp-modal-close" id="sp-conn-modal-close">&times;</button>
            </div>
            <form id="sp-conn-form">
                <input type="hidden" id="sp-conn-id">
                <div class="sp-modal-body">
                    <div class="sp-form">
                        <div class="sp-form-group">
                            <label class="sp-form-label" for="sp-conn-name">Название *</label>
                            <input type="text" class="sp-form-input" id="sp-conn-name" placeholder="Мой сервер" required>
                        </div>

                        <div class="sp-form-row">
                            <div class="sp-form-group" style="flex: 3;">
                                <label class="sp-form-label" for="sp-conn-host">Хост / IP *</label>
                                <input type="text" class="sp-form-input sp-form-input--mono" id="sp-conn-host" placeholder="192.168.1.1 или server.com" required>
                            </div>
                            <div class="sp-form-group" style="flex: 1;">
                                <label class="sp-form-label" for="sp-conn-port">Порт</label>
                                <input type="number" class="sp-form-input" id="sp-conn-port" value="22" min="1" max="65535">
                            </div>
                        </div>

                        <div class="sp-form-group">
                            <label class="sp-form-label" for="sp-conn-username">Имя пользователя *</label>
                            <input type="text" class="sp-form-input sp-form-input--mono" id="sp-conn-username" placeholder="root" required>
                        </div>

                        <div class="sp-form-group">
                            <label class="sp-form-label" for="sp-conn-auth-type">Тип авторизации</label>
                            <select class="sp-form-select" id="sp-conn-auth-type">
                                <option value="password">Пароль</option>
                                <option value="key">SSH-ключ</option>
                            </select>
                        </div>

                        <div class="sp-form-group" id="sp-conn-password-group">
                            <label class="sp-form-label" for="sp-conn-password">Пароль</label>
                            <input type="password" class="sp-form-input" id="sp-conn-password" placeholder="Пароль SSH">
                            <p class="sp-form-hint">Пароль будет зашифрован при сохранении</p>
                        </div>

                        <div class="sp-form-group" id="sp-conn-key-group" style="display:none;">
                            <label class="sp-form-label" for="sp-conn-key-id">SSH-ключ</label>
                            <select class="sp-form-select" id="sp-conn-key-id">
                                <option value="">— Выберите ключ —</option>
                                <?php foreach ( $keys as $key ) : ?>
                                    <option value="<?php echo esc_attr( $key['id'] ); ?>">
                                        <?php echo esc_html( $key['name'] ); ?> (<?php echo esc_html( strtoupper( $key['type'] ) ); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ( empty( $keys ) ) : ?>
                                <p class="sp-form-hint">Нет созданных ключей. <a href="<?php echo esc_url( admin_url( 'admin.php?page=shellpilot-keys' ) ); ?>">Создать SSH-ключ</a></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="sp-modal-footer">
                    <button type="button" class="sp-btn" id="sp-conn-modal-cancel">Отмена</button>
                    <button type="submit" class="sp-btn sp-btn--primary" id="sp-conn-submit">
                        <span class="dashicons dashicons-saved"></span>
                        Сохранить
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <div class="sp-footer">
        ShellPilot v<?php echo esc_html( SHELLPILOT_VERSION ); ?> · Разработано <a href="https://buyreadysite.com" target="_blank" rel="noopener noreferrer">BuyReadySite.com</a>
    </div>
</div>
