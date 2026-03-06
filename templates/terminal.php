<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$connections = get_option( 'shellpilot_connections', array() );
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
                <h1 class="sp-header-title">ShellPilot</h1>
                <p class="sp-header-subtitle">Терминал — выполнение команд на сервере</p>
            </div>
        </div>
        <div class="sp-header-right">
            <span class="sp-badge sp-badge--success">
                <span class="sp-badge-dot"></span>
                Подключён
            </span>
        </div>
    </div>

    <!-- System Info -->
    <div class="sp-info-grid" style="margin-bottom: 20px;">
        <div class="sp-info-item">
            <div class="sp-info-label">Хост</div>
            <div class="sp-info-value" id="sp-info-hostname">—</div>
        </div>
        <div class="sp-info-item">
            <div class="sp-info-label">ОС</div>
            <div class="sp-info-value" id="sp-info-os">—</div>
        </div>
        <div class="sp-info-item">
            <div class="sp-info-label">PHP</div>
            <div class="sp-info-value" id="sp-info-php">—</div>
        </div>
        <div class="sp-info-item">
            <div class="sp-info-label">Пользователь</div>
            <div class="sp-info-value" id="sp-info-user">—</div>
        </div>
        <div class="sp-info-item">
            <div class="sp-info-label">WordPress</div>
            <div class="sp-info-value" id="sp-info-wp">—</div>
        </div>
        <div class="sp-info-item">
            <div class="sp-info-label">Рабочая директория</div>
            <div class="sp-info-value" id="sp-info-cwd">—</div>
        </div>
    </div>

    <!-- Terminal -->
    <div class="sp-card">
        <div class="sp-terminal-wrap">
            <!-- Connection bar -->
            <div class="sp-connection-bar">
                <label for="sp-connection-select">Подключение:</label>
                <select id="sp-connection-select" class="sp-connection-select">
                    <option value="local">🖥️ Локальный сервер</option>
                    <?php foreach ( $connections as $conn ) : ?>
                        <option value="<?php echo esc_attr( $conn['id'] ); ?>"
                            <?php selected( isset( $_GET['conn'] ) ? sanitize_text_field( wp_unslash( $_GET['conn'] ) ) : '', $conn['id'] ); ?>>
                            🌐 <?php echo esc_html( $conn['name'] ); ?> (<?php echo esc_html( $conn['host'] ); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="sp-btn sp-btn--sm" id="sp-terminal-clear">
                    <span class="dashicons dashicons-dismiss"></span> Очистить
                </button>
            </div>

            <!-- Toolbar -->
            <div class="sp-terminal-toolbar">
                <div class="sp-terminal-dots">
                    <span class="sp-terminal-dot sp-terminal-dot--red"></span>
                    <span class="sp-terminal-dot sp-terminal-dot--yellow"></span>
                    <span class="sp-terminal-dot sp-terminal-dot--green"></span>
                </div>
                <div class="sp-terminal-title">ShellPilot Terminal</div>
                <div class="sp-terminal-actions"></div>
            </div>

            <!-- Output -->
            <div class="sp-terminal-output" id="sp-terminal-output"></div>

            <!-- Input -->
            <div class="sp-terminal-input-wrap">
                <span class="sp-terminal-prompt-label" id="sp-terminal-prompt">user@server:~ $</span>
                <input type="text" class="sp-terminal-input" id="sp-terminal-input"
                       placeholder="Введите команду..." autocomplete="off" spellcheck="false">
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="sp-footer">
        ShellPilot v<?php echo esc_html( SHELLPILOT_VERSION ); ?> · Разработано <a href="https://buyreadysite.com" target="_blank" rel="noopener noreferrer">BuyReadySite.com</a>
    </div>
</div>
