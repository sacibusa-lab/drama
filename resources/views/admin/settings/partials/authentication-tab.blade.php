<div x-show="activeTab === 'authentication'" x-cloak>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Authentication &amp; Login Providers</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <form method="POST" action="{{ url('/settings/authentication') }}" class="space-y-6">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                    <input type="hidden" name="_method" value="PUT">
                    <div class="space-y-6">
                        <div>
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Google Login (OAuth)</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Web + Mobile</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                                    <div>
                                        <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Enable Google Login</span>
                                        <span class="block text-[10px] text-slate-500 mt-0.5">Allow users to sign up / sign in using Google.</span>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="google_oauth_enabled" value="0">
                                        <input type="checkbox" name="google_oauth_enabled" value="1" @checked(setting('google_oauth_enabled', '1') === '1') class="sr-only dr-settings-toggle-input">
                                        <div class="dr-settings-toggle-track"></div>
                                    </label>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Google Client ID</label>
                                    <input type="text" name="google_client_id" value="{{ setting('google_client_id', '') }}" placeholder="xxxxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx.apps.googleusercontent.com" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Google Client Secret</label>
                                    <input type="password" name="google_client_secret" value="" placeholder="Leave blank to keep current secret" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Authorized redirect URI (Web)</label>
                                    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono break-all">
                                        {{ url('/') }}/auth/google/callback
                                    </div>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Mobile verify endpoint (API)</label>
                                    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono break-all">
                                        {{ url('/') }}/api/v1/auth/google
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-900 dark:bg-zinc-100"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Apple Login</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Mobile only (iOS)</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                                    <div>
                                        <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Enable Apple Login</span>
                                        <span class="block text-[10px] text-slate-500 mt-0.5">App sends Apple identityToken to the API for verification.</span>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="apple_login_enabled" value="0">
                                        <input type="checkbox" name="apple_login_enabled" value="1" @checked(setting('apple_login_enabled', '1') === '1') class="sr-only dr-settings-toggle-input">
                                        <div class="dr-settings-toggle-track"></div>
                                    </label>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Apple Client ID (Bundle ID)</label>
                                    <input type="text" name="apple_client_id" value="{{ setting('apple_client_id', '') }}" placeholder="com.yourcompany.yourapp" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Mobile verify endpoint (API)</label>
                                    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono break-all">
                                        {{ url('/') }}/api/v1/auth/apple
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Phone Login (Firebase)</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Web + Mobile</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                                    <div>
                                        <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Enable Phone Login</span>
                                        <span class="block text-[10px] text-slate-500 mt-0.5">Uses Firebase Phone Auth. Client sends Firebase ID token to the API.</span>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="phone_login_enabled" value="0">
                                        <input type="checkbox" name="phone_login_enabled" value="1" @checked(setting('phone_login_enabled', '1') === '1') class="sr-only dr-settings-toggle-input">
                                        <div class="dr-settings-toggle-track"></div>
                                    </label>
                                </div>

                                <div class="md:col-span-2">
                                    <div class="p-3 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-[11px] text-slate-600 dark:text-zinc-400">
                                        Make sure Firebase Project ID is configured in the Firebase tab, and your app/web uses the same project.
                                    </div>
                                </div>

                                <input type="hidden" id="firebase_project_id" name="firebase_project_id" value="{{ setting('firebase_project_id', '') }}">

                                <div class="md:col-span-2 space-y-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300">Paste Firebase Web Config</label>
                                    <textarea id="firebase_web_config_paste" rows="5" placeholder='Paste the full firebaseConfig block from Firebase console...'
                                        class="w-full px-3.5 py-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100 font-mono"></textarea>
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="text-[10px] text-slate-500 dark:text-zinc-500">
                                            We will auto-fill apiKey/authDomain/projectId/appId/senderId.
                                        </div>
                                        <button type="button" onclick="window.importFirebaseWebConfig && window.importFirebaseWebConfig()"
                                            class="px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">
                                            Import
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Web API Key</label>
                                    <input id="firebase_web_api_key" type="text" name="firebase_web_api_key" value="{{ setting('firebase_web_api_key', '') }}" placeholder="AIza..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Auth Domain</label>
                                    <input id="firebase_web_auth_domain" type="text" name="firebase_web_auth_domain" value="{{ setting('firebase_web_auth_domain', '') }}" placeholder="your-project.firebaseapp.com" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Web App ID</label>
                                    <input id="firebase_web_app_id" type="text" name="firebase_web_app_id" value="{{ setting('firebase_web_app_id', '') }}" placeholder="1:1234567890:web:..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Sender ID</label>
                                    <input id="firebase_web_messaging_sender_id" type="text" name="firebase_web_messaging_sender_id" value="{{ setting('firebase_web_messaging_sender_id', '') }}" placeholder="1234567890" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                                                    </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Verify endpoint (API)</label>
                                    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono break-all">
                                        {{ url('/') }}/api/v1/auth/phone
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Email Verification (OTP)</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Mobile</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                                    <div>
                                        <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Allow skipping verification</span>
                                        <span class="block text-[10px] text-slate-500 mt-0.5">Controls whether the app can skip email OTP verification.</span>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="mobile_allow_email_verification_skip" value="0">
                                        <input type="checkbox" name="mobile_allow_email_verification_skip" value="1" @checked(setting('mobile_allow_email_verification_skip', '1') === '1') class="sr-only dr-settings-toggle-input">
                                        <div class="dr-settings-toggle-track"></div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Usernames</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Web + Mobile</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Username Prefix</label>
                                    <input type="text" name="username_prefix" value="{{ setting('username_prefix', 'Drama') }}" placeholder="Drama" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                    <p class="text-[10px] text-slate-500 mt-1">Example: Drama_33944 (letters/numbers/_ only)</p>
                                                                    </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        window.importFirebaseWebConfig = function () {
                            const src = document.getElementById('firebase_web_config_paste')?.value || '';
                            const pick = (key) => {
                                const re = new RegExp(key + "\\s*:\\s*[\\\"']([^\\\"']+)[\\\"']");
                                const m = src.match(re);
                                return m ? m[1] : '';
                            };

                            const mapped = {
                                firebase_web_api_key: pick('apiKey'),
                                firebase_web_auth_domain: pick('authDomain'),
                                firebase_project_id: pick('projectId'),
                                firebase_web_messaging_sender_id: pick('messagingSenderId'),
                                firebase_web_app_id: pick('appId'),
                            };

                            const apply = (id, val) => {
                                const el = document.getElementById(id);
                                if (!el || !val) return;
                                el.value = val;
                                el.dispatchEvent(new Event('input', { bubbles: true }));
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                            };

                            apply('firebase_web_api_key', mapped.firebase_web_api_key);
                            apply('firebase_web_auth_domain', mapped.firebase_web_auth_domain);
                            apply('firebase_project_id', mapped.firebase_project_id);
                            apply('firebase_web_messaging_sender_id', mapped.firebase_web_messaging_sender_id);
                            apply('firebase_web_app_id', mapped.firebase_web_app_id);

                            const ok = mapped.firebase_web_api_key && mapped.firebase_web_auth_domain && mapped.firebase_project_id && mapped.firebase_web_app_id && mapped.firebase_web_messaging_sender_id;
                            if (window.Alpine && Alpine.store && Alpine.store('toast')) {
                                Alpine.store('toast').add(ok ? 'Firebase config imported.' : 'Could not import. Paste the firebaseConfig object from Firebase console.', ok ? 'success' : 'error');
                            } else if (!ok) {
                                alert('Could not import. Paste the firebaseConfig object from Firebase console.');
                            }
                        };
                    </script>

                    <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save Authentication Settings</span>
    </button>
                    </div>
                </form>
    </div>
</div>
        </div>
