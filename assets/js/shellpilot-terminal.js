/**
 * ShellPilot Terminal JS
 * Developer: BuyReadySite.com
 */
(function($) {
    'use strict';

    const Terminal = {
        history: [],
        historyIndex: -1,
        currentConnection: 'local',
        isProcessing: false,

        init() {
            this.$output = $('#sp-terminal-output');
            this.$input = $('#sp-terminal-input');
            this.$promptLabel = $('#sp-terminal-prompt');
            this.$connectionSelect = $('#sp-connection-select');

            this.bindEvents();
            this.loadSystemInfo();
            this.printWelcome();
            this.$input.focus();
        },

        bindEvents() {
            this.$input.on('keydown', (e) => this.handleKeyDown(e));
            this.$output.on('click', () => this.$input.focus());
            this.$connectionSelect.on('change', () => this.switchConnection());
            $('#sp-terminal-clear').on('click', () => this.clear());
        },

        handleKeyDown(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const cmd = this.$input.val().trim();
                if (cmd) {
                    this.execute(cmd);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                this.navigateHistory(-1);
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                this.navigateHistory(1);
            } else if (e.key === 'c' && e.ctrlKey) {
                if (this.isProcessing) {
                    this.printLine('^C', 'error');
                    this.isProcessing = false;
                    this.setInputEnabled(true);
                }
            } else if (e.key === 'l' && e.ctrlKey) {
                e.preventDefault();
                this.clear();
            }
        },

        async execute(command) {
            // Print the command
            this.printPromptLine(command);
            this.$input.val('');

            // Add to history
            this.history.push(command);
            this.historyIndex = this.history.length;

            // Handle local commands
            if (command === 'clear' || command === 'cls') {
                this.clear();
                return;
            }

            if (command === 'help') {
                this.printHelp();
                return;
            }

            this.isProcessing = true;
            this.setInputEnabled(false);

            const isSSH = this.currentConnection !== 'local';
            const action = isSSH ? 'shellpilot_ssh_exec' : 'shellpilot_exec';
            const data = {
                action: action,
                nonce: shellpilotTerminal.nonce,
                command: command,
            };

            if (isSSH) {
                data.connection_id = this.currentConnection;
            }

            try {
                const response = await $.post(shellpilotTerminal.ajaxUrl, data);
                if (response.success && response.data) {
                    const output = response.data.output || response.data.data?.output || '';
                    const exitCode = response.data.exit_code ?? response.data.data?.exit_code ?? 0;
                    const cwd = response.data.cwd || response.data.data?.cwd || '';

                    if (output) {
                        const cls = exitCode !== 0 ? 'error' : '';
                        this.printLine(output, cls);
                    }

                    if (cwd && !isSSH) {
                        this.updatePrompt(cwd);
                    }
                } else {
                    this.printLine(response.data || 'Error executing command.', 'error');
                }
            } catch (err) {
                this.printLine('Connection error: ' + err.statusText, 'error');
            }

            this.isProcessing = false;
            this.setInputEnabled(true);
            this.$input.focus();
        },

        printWelcome() {
            const lines = [
                '╔══════════════════════════════════════════════════════╗',
                '║           ShellPilot Terminal v' + (typeof SHELLPILOT_VERSION !== 'undefined' ? SHELLPILOT_VERSION : '1.0.0') + '                 ║',
                '║         Developed by BuyReadySite.com                ║',
                '╚══════════════════════════════════════════════════════╝',
                '',
                'Type "help" for available commands.',
                '',
            ];
            lines.forEach(line => this.printLine(line, 'info'));
        },

        printHelp() {
            const lines = [
                'Built-in commands:',
                '  help     — Show this help message',
                '  clear    — Clear terminal output',
                '',
                'Keyboard shortcuts:',
                '  Ctrl+C   — Cancel current operation',
                '  Ctrl+L   — Clear screen',
                '  ↑ / ↓    — Navigate command history',
                '',
                'All other commands are executed on the server.',
                'Use the connection selector to switch between',
                'local server and remote SSH connections.',
                '',
            ];
            lines.forEach(line => this.printLine(line, 'system'));
        },

        printLine(text, cls = '') {
            const $line = $('<div>').addClass('sp-terminal-line');
            if (cls) {
                $line.addClass('sp-terminal-line--' + cls);
            }
            $line.text(text);
            this.$output.append($line);
            this.scrollToBottom();
        },

        printPromptLine(command) {
            const promptText = this.$promptLabel.text();
            const $line = $('<div>').addClass('sp-terminal-line sp-terminal-line--prompt');
            $line.html(
                '<span class="sp-prompt-user">' + this.escapeHtml(promptText) + '</span> ' +
                this.escapeHtml(command)
            );
            this.$output.append($line);
            this.scrollToBottom();
        },

        updatePrompt(cwd) {
            const user = this.systemInfo ? this.systemInfo.user : 'user';
            const hostname = this.systemInfo ? this.systemInfo.hostname : 'server';
            const home = this.systemInfo ? this.systemInfo.home : '';
            let displayPath = cwd;
            if (home && cwd.startsWith(home)) {
                displayPath = '~' + cwd.substring(home.length);
            }
            this.$promptLabel.text(user + '@' + hostname + ':' + displayPath + ' $');
        },

        async loadSystemInfo() {
            try {
                const response = await $.post(shellpilotTerminal.ajaxUrl, {
                    action: 'shellpilot_system_info',
                    nonce: shellpilotTerminal.nonce,
                });
                if (response.success && response.data) {
                    this.systemInfo = response.data;
                    this.updatePrompt(response.data.cwd);

                    // Update info cards
                    $('#sp-info-hostname').text(response.data.hostname);
                    $('#sp-info-os').text(response.data.os);
                    $('#sp-info-php').text(response.data.php);
                    $('#sp-info-user').text(response.data.user);
                    $('#sp-info-wp').text(response.data.wp_version);
                    $('#sp-info-cwd').text(response.data.cwd);
                }
            } catch (e) {
                // Silently fail
            }
        },

        switchConnection() {
            this.currentConnection = this.$connectionSelect.val();
            if (this.currentConnection === 'local') {
                this.loadSystemInfo();
                this.printLine('Switched to local server.', 'info');
            } else {
                const name = this.$connectionSelect.find('option:selected').text();
                this.$promptLabel.text('ssh:' + name + ' $');
                this.printLine('Switched to remote: ' + name, 'info');
            }
            this.$input.focus();
        },

        navigateHistory(direction) {
            if (this.history.length === 0) return;

            this.historyIndex += direction;
            if (this.historyIndex < 0) this.historyIndex = 0;
            if (this.historyIndex >= this.history.length) {
                this.historyIndex = this.history.length;
                this.$input.val('');
                return;
            }
            this.$input.val(this.history[this.historyIndex]);
        },

        clear() {
            this.$output.empty();
        },

        scrollToBottom() {
            this.$output.scrollTop(this.$output[0].scrollHeight);
        },

        setInputEnabled(enabled) {
            this.$input.prop('disabled', !enabled);
            if (enabled) {
                this.$input.focus();
            }
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    $(document).ready(() => {
        if ($('#sp-terminal-output').length) {
            Terminal.init();
        }
    });

})(jQuery);
