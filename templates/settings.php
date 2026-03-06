<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$logging     = get_option( 'shellpilot_command_logging', '1' );
$max_log     = get_option( 'shellpilot_max_log_entries', 500 );
$command_log = get_option( 'shellpilot_command_log', array() );
$keys_dir    = ShellPilot::get_keys_directory();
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
                <h1 class="sp-header-title">Настройки</h1>
                <p class="sp-header-subtitle">Конфигурация ShellPilot</p>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="sp-stats">
        <div class="sp-stat">
            <div class="sp-stat-value"><?php echo count( ShellPilot_Keys::get_all_keys() ); ?></div>
            <div class="sp-stat-label">SSH-ключей</div>
        </div>
        <div class="sp-stat">
            <div class="sp-stat-value"><?php echo count( get_option( 'shellpilot_connections', array() ) ); ?></div>
            <div class="sp-stat-label">Подключений</div>
        </div>
        <div class="sp-stat">
            <div class="sp-stat-value"><?php echo count( $command_log ); ?></div>
            <div class="sp-stat-label">Команд в логе</div>
        </div>
        <div class="sp-stat">
            <div class="sp-stat-value"><?php echo esc_html( PHP_VERSION ); ?></div>
            <div class="sp-stat-label">Версия PHP</div>
        </div>
    </div>

    <!-- Settings Form -->
    <div class="sp-card">
        <div class="sp-card-header">
            <h2 class="sp-card-title">
                <span class="dashicons dashicons-admin-generic"></span>
                Основные настройки
            </h2>
        </div>
        <div class="sp-card-body">
            <form method="post">
                <?php wp_nonce_field( 'shellpilot_save_settings', 'shellpilot_settings_nonce' ); ?>

                <div class="sp-settings-section">
                    <h3 class="sp-settings-section-title">Логирование</h3>

                    <div class="sp-toggle-wrap">
                        <label class="sp-toggle">
                            <input type="checkbox" name="command_logging" value="1" <?php checked( $logging, '1' ); ?>>
                            <span class="sp-toggle-slider"></span>
                        </label>
                        <span class="sp-toggle-label">Логировать выполненные команды</span>
                    </div>

                    <div class="sp-form-group" style="max-width: 300px;">
                        <label class="sp-form-label" for="max_log_entries">Максимум записей в логе</label>
                        <input type="number" class="sp-form-input" name="max_log_entries" id="max_log_entries"
                               value="<?php echo esc_attr( $max_log ); ?>" min="10" max="10000">
                    </div>
                </div>

                <div class="sp-settings-section">
                    <h3 class="sp-settings-section-title">Системная информация</h3>
                    <div class="sp-info-grid">
                        <div class="sp-info-item">
                            <div class="sp-info-label">Версия плагина</div>
                            <div class="sp-info-value"><?php echo esc_html( SHELLPILOT_VERSION ); ?></div>
                        </div>
                        <div class="sp-info-item">
                            <div class="sp-info-label">Хранилище ключей</div>
                            <div class="sp-info-value" style="font-size: 11px;"><?php echo esc_html( $keys_dir ); ?></div>
                        </div>
                        <div class="sp-info-item">
                            <div class="sp-info-label">ssh-keygen</div>
                            <div class="sp-info-value">
                                <?php
                                $keygen = shell_exec( 'which ssh-keygen 2>/dev/null' );
                                echo $keygen ? '✅ ' . esc_html( trim( $keygen ) ) : '❌ Не найден';
                                ?>
                            </div>
                        </div>
                        <div class="sp-info-item">
                            <div class="sp-info-label">sshpass</div>
                            <div class="sp-info-value">
                                <?php
                                $sshpass = shell_exec( 'which sshpass 2>/dev/null' );
                                echo $sshpass ? '✅ ' . esc_html( trim( $sshpass ) ) : '⚠️ Не установлен';
                                ?>
                            </div>
                        </div>
                        <div class="sp-info-item">
                            <div class="sp-info-label">proc_open</div>
                            <div class="sp-info-value">
                                <?php echo function_exists( 'proc_open' ) ? '✅ Доступен' : '❌ Отключён'; ?>
                            </div>
                        </div>
                        <div class="sp-info-item">
                            <div class="sp-info-label">OpenSSL</div>
                            <div class="sp-info-value">
                                <?php echo extension_loaded( 'openssl' ) ? '✅ ' . OPENSSL_VERSION_TEXT : '❌ Не загружен'; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sp-form-actions">
                    <button type="submit" class="sp-btn sp-btn--primary sp-btn--lg">
                        <span class="dashicons dashicons-saved"></span>
                        Сохранить настройки
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Command Log -->
    <?php if ( ! empty( $command_log ) ) : ?>
    <div class="sp-card">
        <div class="sp-card-header">
            <h2 class="sp-card-title">
                <span class="dashicons dashicons-list-view"></span>
                Лог команд
            </h2>
            <span class="sp-badge"><?php echo count( $command_log ); ?> записей</span>
        </div>
        <div class="sp-card-body sp-card-body--flush">
            <div class="sp-table-wrap">
                <table class="sp-table">
                    <thead>
                        <tr>
                            <th>Время</th>
                            <th>Команда</th>
                            <th>Код</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( array_reverse( $command_log ) as $entry ) : ?>
                        <tr>
                            <td style="white-space: nowrap; color: var(--sp-text-dim);">
                                <?php echo esc_html( $entry['time'] ); ?>
                            </td>
                            <td class="sp-mono">
                                <?php echo esc_html( $entry['command'] ); ?>
                            </td>
                            <td>
                                <?php if ( 0 === (int) $entry['exit_code'] ) : ?>
                                    <span style="color: var(--sp-green);">✓ 0</span>
                                <?php else : ?>
                                    <span style="color: var(--sp-red);">✗ <?php echo esc_html( $entry['exit_code'] ); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="sp-footer">
        ShellPilot v<?php echo esc_html( SHELLPILOT_VERSION ); ?> · Разработано <a href="https://buyreadysite.com" target="_blank" rel="noopener noreferrer">BuyReadySite.com</a>
    </div>
</div>
