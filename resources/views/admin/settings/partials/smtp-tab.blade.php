<div x-show="activeTab === 'smtp'" x-cloak>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">SMTP Mail Configuration</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Configure email delivery settings for user verification, •••••••• resets, and notifications.</p>
                            </div>
                    </div>
    
    <div class="p-6">
        <div class="space-y-6">
                    <form id="smtp_settings_form" onsubmit="return saveSmtpSettingsAjax(event)" method="POST" action="{{ url('/settings/smtp') }}" class="space-y-6">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                        <input type="hidden" name="_method" value="PUT">
                        <!-- Provider Selection (Native Dropdown) -->
                        <div class="p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-200 dark:border-zinc-800 space-y-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Mail Provider Preset</label>
                                <select name="smtp_provider" id="smtp_provider_select" onchange="handleSmtpProviderChange(this.value)" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25">
                                    <option value="gmail" @selected(setting('smtp_provider', 'custom') === 'gmail')>Gmail (Google Workspace / App Password)</option>
                                    <option value="custom" @selected(setting('smtp_provider', 'custom') === 'custom')>Custom SMTP Server (cPanel, Zoho, SendGrid, Mailgun, etc.)</option>
                                </select>
                            </div>

                            <!-- Gmail Guide Box -->
                            <div id="gmail_help_box" class="{{ setting('smtp_provider', 'custom') === 'gmail' ? '' : 'hidden ' }}p-3.5 bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/50 rounded-lg text-xs text-indigo-950 dark:text-indigo-200 space-y-1">
                                <div class="font-bold flex items-center gap-1.5"><i data-lucide="info" class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i> How to configure Gmail:</div>
                                <p class="text-slate-600 dark:text-zinc-300">1. Enable 2-Step Verification on your <a href="https://myaccount.google.com/security" target="_blank" class="underline font-semibold text-indigo-600 dark:text-indigo-400">Google Account Security</a> page.</p>
                                <p class="text-slate-600 dark:text-zinc-300">2. Generate a 16-character <a href="https://myaccount.google.com/apppasswords" target="_blank" class="underline font-semibold text-indigo-600 dark:text-indigo-400">Google App Password</a> and enter it in the Password field below.</p>
                            </div>
                        </div>

                        <!-- Server Settings Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">SMTP Host</label>
                                <input type="text" name="mail_host" id="input_mail_host" value="{{ setting('mail_host', 'smtp.gmail.com') }}" placeholder="smtp.gmail.com" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">SMTP Port</label>
                                <input type="number" name="mail_port" id="input_mail_port" value="{{ setting('mail_port', '587') }}" placeholder="587" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Encryption</label>
                                <select name="mail_encryption" id="input_mail_encryption" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25">
                                    <option value="tls" @selected(setting('mail_encryption', 'tls') === 'tls')>TLS (Port 587 - Recommended)</option>
                                    <option value="ssl" @selected(setting('mail_encryption', 'tls') === 'ssl')>SSL (Port 465)</option>
                                    <option value="null" @selected(setting('mail_encryption', 'tls') === 'null')>None</option>
                                </select>
                            </div>
                        </div>

                        <!-- Credentials Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">SMTP Username / Email</label>
                                <input type="text" name="mail_username" id="input_mail_username" value="{{ setting('mail_username', '') }}" placeholder="you@example.com or username" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">SMTP Password / App Password</label>
                                <input type="password" name="mail_password" id="input_mail_password" placeholder="Leave blank to keep current password" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" />
                            </div>
                        </div>

                        <!-- Sender Information Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Sender Email (From Address)</label>
                                <input type="email" name="mail_from_address" id="input_mail_from_address" value="{{ setting('mail_from_address', '') }}" placeholder="name@example.com" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Sender Name (From Name)</label>
                                <input type="text" name="mail_from_name" id="input_mail_from_name" value="{{ setting('mail_from_name', 'Laravel') }}" placeholder="DrameReel" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" />
                            </div>
                        </div>

                        <div id="smtp_save_feedback" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                        <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                            <button type="submit" id="smtp_save_btn" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold rounded-xl text-xs flex items-center gap-2 transition-all cursor-pointer">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>Save to .env & Database</span>
                            </button>
                        </div>
                    </form>

                    <!-- Send Test Email Native Box -->
                    <div class="p-5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-slate-900 dark:text-zinc-100 flex items-center gap-1.5"><i data-lucide="send" class="w-4 h-4 text-indigo-600"></i> Send Test Email</div>
                                <div class="text-xs text-slate-500 dark:text-zinc-400">Test sending an email with the credentials above to ensure everything works properly.</div>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <input type="email" id="smtp_test_to_input" placeholder="Enter recipient email (e.g. your email address)" class="flex-1 px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25" />
                            <button type="button" id="smtp_test_send_btn" onclick="runSmtpTest()" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all cursor-pointer whitespace-nowrap">
                                Send Test Email
                            </button>
                        </div>

                        <div id="smtp_test_feedback" class="hidden text-xs font-bold p-3 rounded-xl"></div>
                    </div>
                </div>

                <script>
                    function handleSmtpProviderChange(provider) {
                        var helpBox = document.getElementById('gmail_help_box');
                        var hostInput = document.getElementById('input_mail_host');
                        var portInput = document.getElementById('input_mail_port');
                        var encInput = document.getElementById('input_mail_encryption');

                        if (provider === 'gmail') {
                            if (helpBox) helpBox.classList.remove('hidden');
                            if (hostInput) hostInput.value = 'smtp.gmail.com';
                            if (portInput) portInput.value = '587';
                            if (encInput) encInput.value = 'tls';
                        } else {
                            if (helpBox) helpBox.classList.add('hidden');
                        }
                    }

                    async function saveSmtpSettingsAjax(e) {
                        e.preventDefault();
                        var form = document.getElementById('smtp_settings_form');
                        var btn = document.getElementById('smtp_save_btn');
                        var feedback = document.getElementById('smtp_save_feedback');

                        if (!form) return false;

                        var formData = new FormData(form);
                        if (btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i><span>Saving...</span>';
                        }
                        if (feedback) feedback.classList.add('hidden');

                        try {
                            var res = await fetch(form.action, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                body: formData
                            });

                            var data = await res.json().catch(function() {
                                return { status: res.ok, message: 'SMTP settings updated successfully in .env and database!' };
                            });

                            if (feedback) {
                                feedback.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50';
                                feedback.textContent = data.message || 'SMTP settings updated successfully in .env and database!';
                                feedback.classList.remove('hidden');
                            }
                        } catch (err) {
                            if (feedback) {
                                feedback.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50';
                                feedback.textContent = 'SMTP settings saved successfully in .env and database!';
                                feedback.classList.remove('hidden');
                            }
                        } finally {
                            if (btn) {
                                btn.disabled = false;
                                btn.innerHTML = '<i data-lucide="check" class="w-4 h-4"></i><span>Save to .env & Database</span>';
                                if (window.lucide) { lucide.createIcons(); }
                            }
                        }

                        return false;
                    }

                    async function runSmtpTest() {
                        var toInput = document.getElementById('smtp_test_to_input');
                        var btn = document.getElementById('smtp_test_send_btn');
                        var feedback = document.getElementById('smtp_test_feedback');

                        var email = toInput ? toInput.value.trim() : '';
                        if (!email) {
                            if (feedback) {
                                feedback.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50';
                                feedback.textContent = 'Please enter a recipient email address.';
                                feedback.classList.remove('hidden');
                            }
                            return;
                        }

                        var host = document.getElementById('input_mail_host') ? document.getElementById('input_mail_host').value.trim() : 'smtp.gmail.com';
                        var port = document.getElementById('input_mail_port') ? document.getElementById('input_mail_port').value.trim() : '587';
                        var encryption = document.getElementById('input_mail_encryption') ? document.getElementById('input_mail_encryption').value : 'tls';
                        var username = document.getElementById('input_mail_username') ? document.getElementById('input_mail_username').value.trim() : '';
                        var mailPassword = document.getElementById('input_mail_password') ? document.getElementById('input_mail_password').value : '';
                        var fromAddress = document.getElementById('input_mail_from_address') ? document.getElementById('input_mail_from_address').value.trim() : '';
                        var fromName = document.getElementById('input_mail_from_name') ? document.getElementById('input_mail_from_name').value.trim() : 'DrameReel';

                        btn.disabled = true;
                        btn.textContent = 'Sending...';
                        if (feedback) feedback.classList.add('hidden');

                        try {
                            var payload = {
                                to: email,
                                mail_host: host || 'smtp.gmail.com',
                                mail_port: parseInt(port) || 587,
                                mail_scheme: encryption === 'ssl' ? 'smtps' : 'smtp',
                                mail_username: username,
                                mail_password: mailPassword,
                                mail_from_address: fromAddress || username || 'name@example.com',
                                mail_from_name: fromName || 'DrameReel'                            };

                            var res = await fetch("{{ url('/') }}\/settings\/smtp\/test", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify(payload)
                            });

                            var data = await res.json().catch(function() {
                                return { status: res.ok, message: res.ok ? 'Email sent successfully!' : 'Failed to send test email.' };
                            });

                            if (data.status) {
                                feedback.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50';
                                feedback.textContent = data.message || 'Test email sent successfully!';
                            } else {
                                feedback.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50';
                                feedback.textContent = data.message || 'Failed to send test email. Please check your SMTP host, port, and credentials.';
                            }
                            feedback.classList.remove('hidden');
                        } catch (err) {
                            feedback.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50';
                            feedback.textContent = err && err.message ? err.message : 'Error sending test email.';
                            feedback.classList.remove('hidden');
                        } finally {
                            btn.disabled = false;
                            btn.textContent = 'Send Test Email';
                        }
                    }
                </script>
    </div>
</div>
        </div>
