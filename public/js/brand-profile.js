(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const page = document.getElementById('brand-profile-page');
        if (!page) return;

        const tabs = Array.from(page.querySelectorAll('[data-tab]'));
        const panels = Array.from(page.querySelectorAll('.brand-profile-panel'));

        const previousButton = page.querySelector('#brand-profile-previous');
        const nextButton = page.querySelector('#brand-profile-next');
        const currentSectionLabel = page.querySelector('#brand-profile-current-section');
        const progressText = page.querySelector('#brand-profile-progress-text');
        const progressBar = page.querySelector('#brand-profile-progress-bar');

        const aiAnalyzeButton = page.querySelector('[data-brand-ai-analyze]');
        const aiStatus = page.querySelector('[data-brand-ai-status]');

        const assetsStoreUrl = page.dataset.assetsStoreUrl;
        const assetsIndexUrl = page.dataset.assetsIndexUrl;
        const assetsApprovalUrl = page.dataset.assetsApprovalUrl;
        const draftSaveUrl = page.dataset.draftSaveUrl;
        const reportUrl = page.dataset.reportUrl;
        const csrfToken = page.dataset.csrfToken;

        let profileData = {};
        let approvedProfile = {};

        try {
            profileData = JSON.parse(page.dataset.profileData || '{}');
        } catch (error) {
            console.error('Brand profile draft data could not be parsed:', error);
        }

        try {
            approvedProfile = JSON.parse(page.dataset.approvedProfile || '{}');
        } catch (error) {
            console.error('Approved brand profile data could not be parsed:', error);
        }

        let currentIndex = 0;
        const totalSections = tabs.length;

        const savedAssets = new Map();
        const draftSaveTimers = new Map();
        const draftSaveQueues = new Map();
        const approvalControls = new Map();

        const sectionNames = {
            basic_info: 'اسم العلامة ونشاطها',
            vision_mission_values: 'الرؤية والرسالة والقيم',
            visual_identity: 'الهوية البصرية',
            personality: 'شخصية العلامة',
            communication: 'نبرة التواصل',
            positioning: 'الميزة التنافسية',
            goals: 'الأهداف التسويقية والتجارية'
        };

        const requiredFields = {
            basic_info: ['name', 'industry', 'business_description'],
            vision_mission_values: ['vision', 'mission', 'values'],
            visual_identity: ['primary_color', 'visual_description'],
            personality: ['personality_description', 'personality_traits'],
            communication: ['tone_description', 'language', 'writing_style'],
            positioning: ['competitive_advantage', 'value_proposition'],
            goals: ['business_goals', 'marketing_goals']
        };

        function setAiStatus(message, type = 'info') {
            if (!aiStatus) return;

            const styles = {
                info: 'bg-sky-50 border-sky-200 text-sky-700',
                success: 'bg-emerald-50 border-emerald-200 text-emerald-700',
                warning: 'bg-amber-50 border-amber-200 text-amber-700',
                error: 'bg-red-50 border-red-200 text-red-700'
            };

            aiStatus.className =
                `rounded-xl border p-3 text-xs leading-6 ${styles[type] || styles.info}`;

            aiStatus.textContent = message;
            aiStatus.classList.remove('hidden');
        }

        function setAssetStatus(section, message, type = 'info') {
            let status = section.querySelector('[data-brand-assets-status]');

            if (!status) {
                status = document.createElement('p');
                status.dataset.brandAssetsStatus = 'true';
                status.className = 'mt-2 text-xs leading-6';
                section.appendChild(status);
            }

            const styles = {
                info: 'text-sky-700',
                success: 'text-emerald-700',
                warning: 'text-amber-700',
                error: 'text-red-700'
            };

            status.className =
                `mt-2 text-xs leading-6 ${styles[type] || styles.info}`;

            status.textContent = message;
        }

        function showSection(index) {
            if (!tabs.length || !panels.length) return;

            currentIndex = Math.max(0, Math.min(index, totalSections - 1));

            tabs.forEach((tab, i) => {
                const active = i === currentIndex;

                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            panels.forEach((panel) => {
                const active =
                    panel.id === tabs[currentIndex].getAttribute('aria-controls');

                panel.hidden = !active;
                panel.classList.toggle('hidden', !active);
            });

            if (currentSectionLabel) {
                currentSectionLabel.textContent =
                    `القسم ${currentIndex + 1} من ${totalSections}`;
            }

            if (previousButton) {
                previousButton.disabled = currentIndex === 0;
            }

            updateNextButton();

            updateProgress();
        }

        function restoreProfileFields() {
            tabs.forEach((tab) => {
                const sectionKey = tab.dataset.tab;
                const panel = page.querySelector(`#panel-${sectionKey}`);
                const savedFields = profileData[sectionKey] || {};

                if (!panel || typeof savedFields !== 'object') return;

                panel.querySelectorAll('[data-profile-field]').forEach((field) => {
                    if (!field.name || !Object.prototype.hasOwnProperty.call(savedFields, field.name)) {
                        return;
                    }

                    const savedValue = savedFields[field.name];
                    field.value = savedValue === null || savedValue === undefined ? '' : String(savedValue);
                });
            });
        }

        function collectSectionFields(sectionKey) {
            const panel = page.querySelector(`#panel-${sectionKey}`);
            const fields = {};

            if (!panel) return fields;

            panel.querySelectorAll('[data-profile-field]').forEach((field) => {
                if (field.name) fields[field.name] = String(field.value || '').trim();
            });

            return fields;
        }

        function sectionMatchesApproved(sectionKey) {
            const approved = approvedProfile[sectionKey];
            if (!approved || !approved.data || typeof approved.data !== 'object') return false;

            const currentFields = collectSectionFields(sectionKey);
            const approvedFields = {};

            Object.keys(currentFields).forEach((fieldKey) => {
                const value = approved.data[fieldKey];
                approvedFields[fieldKey] = value === null || value === undefined ? '' : String(value).trim();
            });

            return JSON.stringify(currentFields) === JSON.stringify(approvedFields);
        }

        function canCreateReport() {
            return tabs.length === Object.keys(requiredFields).length && tabs.every((tab) => {
                const sectionKey = tab.dataset.tab;
                const fields = collectSectionFields(sectionKey);
                const required = requiredFields[sectionKey] || [];
                const complete = required.every((fieldKey) => String(fields[fieldKey] || '').trim() !== '');
                return complete && sectionMatchesApproved(sectionKey);
            });
        }

        function updateNextButton() {
            if (!nextButton) return;

            const isLastSection = currentIndex === totalSections - 1;
            const ready = isLastSection && canCreateReport();

            if (isLastSection) {
                nextButton.innerHTML = ready ?
                    'إنشاء التقرير <i class="fa-solid fa-file-lines mr-1"></i>' :
                    'إنشاء التقرير <i class="fa-solid fa-lock mr-1"></i>';
                nextButton.disabled = !ready;
            } else {
                nextButton.innerHTML = 'القسم التالي <i class="fa-solid fa-arrow-left mr-1"></i>';
                nextButton.disabled = false;
            }
        }

        function updateSectionApprovalUi(sectionKey) {
            const control = approvalControls.get(sectionKey);
            if (!control) return;

            const isApprovedWithoutChanges = sectionMatchesApproved(sectionKey);
            const hasPreviousApproval = Boolean(approvedProfile[sectionKey]);

            control.button.disabled = isApprovedWithoutChanges;
            control.button.textContent = isApprovedWithoutChanges ?
                'تم اعتماد القسم' :
                (hasPreviousApproval ? 'اعتماد التغييرات' : 'مراجعة بيانات القسم واعتمادها');

            control.button.classList.toggle('opacity-60', isApprovedWithoutChanges);
            control.button.classList.toggle('cursor-not-allowed', isApprovedWithoutChanges);

            if (isApprovedWithoutChanges) {
                control.status.textContent = 'القسم معتمد، ولم تُجرَ أي تغييرات على بياناته.';
                control.status.className = 'mt-3 text-sm text-green-700';
            } else if (hasPreviousApproval) {
                control.status.textContent = 'توجد تغييرات على القسم. احفظ المسودة ثم اعتمد التغييرات لتحديث النسخة المعتمدة.';
                control.status.className = 'mt-3 text-sm text-amber-700';
            } else {
                control.status.textContent = '';
                control.status.className = 'mt-3 text-sm';
            }

            updateNextButton();
        }

        async function saveDraftSection(sectionKey) {
            if (!draftSaveUrl || !csrfToken) return;

            const previous = draftSaveQueues.get(sectionKey) || Promise.resolve();
            const task = previous.catch(() => {}).then(async () => {
                const response = await fetch(draftSaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        section: sectionKey,
                        fields: collectSectionFields(sectionKey)
                    })
                });

                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'تعذر حفظ مسودة القسم.');
                }

                profileData[sectionKey] = collectSectionFields(sectionKey);
                updateSectionApprovalUi(sectionKey);
            });

            draftSaveQueues.set(sectionKey, task);

            try {
                await task;
            } catch (error) {
                console.error('Brand profile draft save error:', error);
                const control = approvalControls.get(sectionKey);
                if (control) {
                    control.status.textContent = 'تعذر حفظ المسودة تلقائيًا. تحقق من الاتصال ثم حاول مجددًا.';
                    control.status.className = 'mt-3 text-sm text-red-600';
                }
            } finally {
                if (draftSaveQueues.get(sectionKey) === task) {
                    draftSaveQueues.delete(sectionKey);
                }
            }
        }

        function scheduleDraftSave(sectionKey, immediate = false) {
            const oldTimer = draftSaveTimers.get(sectionKey);
            if (oldTimer) clearTimeout(oldTimer);

            if (immediate) {
                draftSaveTimers.delete(sectionKey);
                saveDraftSection(sectionKey);
                return;
            }

            const timer = setTimeout(() => {
                draftSaveTimers.delete(sectionKey);
                saveDraftSection(sectionKey);
            }, 350);

            draftSaveTimers.set(sectionKey, timer);
        }

        function sectionHasData(tab) {
            const sectionKey = tab.dataset.tab;
            const panel = page.querySelector(`#panel-${sectionKey}`);

            if (!panel) return false;

            const hasFields = Array.from(
                panel.querySelectorAll('[data-profile-field]')
            ).some((field) => String(field.value || '').trim() !== '');

            const hasSavedFiles =
                (savedAssets.get(sectionKey) || []).length > 0;

            return hasFields || hasSavedFiles;
        }

        function updateProgress() {
            const completed = tabs.filter(sectionHasData).length;

            const percentage = totalSections ?
                Math.round((completed / totalSections) * 100) :
                0;

            if (progressText) {
                progressText.textContent =
                    `${completed} من ${totalSections} أقسام تحتوي على بيانات`;
            }

            if (progressBar) {
                progressBar.style.width = `${percentage}%`;
            }
        }

        function formatFileSize(bytes) {
            if (bytes < 1024) return `${bytes} بايت`;

            if (bytes < 1024 * 1024) {
                return `${(bytes / 1024).toFixed(1)} كيلوبايت`;
            }

            return `${(bytes / (1024 * 1024)).toFixed(2)} ميجابايت`;
        }

        function getAssetStatus(asset) {
            const statuses = {
                pending: 'بانتظار مراجعة المرفق واعتماده أو رفضه',
                approved: 'تم اعتماد المرفق',
                rejected: 'تم رفض المرفق'
            };

            return statuses[asset.asset_approval_status] || 'الحالة غير محددة';
        }

        function getAssetEndpoint(assetId, endpoint) {
            if (!assetsApprovalUrl) return null;

            const url = assetsApprovalUrl.replace(
                '__ASSET__',
                encodeURIComponent(assetId)
            );

            return url.replace(/\/approval\/?$/, `/${endpoint}`);
        }

        function createAssetActionButton(label, status, asset, sectionKey) {
            const button = document.createElement('button');

            button.type = 'button';
            button.textContent = label;
            button.dataset.assetDecision = status;

            button.className = status === 'approved' ?
                'px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition' :
                'px-3 py-2 rounded-lg bg-red-600 text-white text-xs font-bold hover:bg-red-700 transition';

            button.addEventListener('click', () => {
                updateAssetApproval(asset, status, sectionKey, button);
            });

            return button;
        }

        function createExtractionButton(asset, sectionKey) {
            const button = document.createElement('button');

            button.type = 'button';
            button.textContent = 'استخراج المعلومات';
            button.className =
                'px-3 py-2 rounded-lg bg-violet-600 text-white text-xs font-bold hover:bg-violet-700 transition';

            button.addEventListener('click', () => {
                extractAssetInformation(asset, sectionKey, button);
            });

            return button;
        }

        function createDeleteAssetButton(asset, sectionKey) {
            const button = document.createElement('button');

            button.type = 'button';
            button.textContent = 'حذف المرفق';
            button.className =
                'px-3 py-2 rounded-lg border border-red-200 bg-white text-red-600 text-xs font-bold hover:bg-red-50 transition';

            button.addEventListener('click', () => {
                deleteAsset(asset, sectionKey, button);
            });

            return button;
        }

        function renderAssets(sectionKey) {
            const panel = page.querySelector(`#panel-${sectionKey}`);
            if (!panel) return;

            const section = panel.querySelector('[data-brand-assets-section]');
            const list = section ?
                section.querySelector('[data-brand-assets-list]') :
                null;

            if (!list) return;

            list.replaceChildren();

            const assets = savedAssets.get(sectionKey) || [];

            if (assets.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-xs text-slate-400 py-2';
                empty.textContent = 'لا توجد ملفات مرفقة محفوظة في هذا القسم.';
                list.appendChild(empty);

                updateProgress();
                return;
            }

            assets.forEach((asset) => {
                const item = document.createElement('div');

                item.className =
                    'flex flex-col gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs';

                const information = document.createElement('div');
                information.className = 'min-w-0 flex-1';

                const name = document.createElement('p');
                name.className = 'font-bold text-slate-700 break-all';
                name.textContent = asset.original_name || 'ملف بدون اسم';

                const details = document.createElement('p');
                details.className = 'text-slate-400 mt-1';

                details.textContent =
                    `${formatFileSize(Number(asset.file_size || 0))} · ${getAssetStatus(asset)}`;

                information.append(name, details);

                const actions = document.createElement('div');
                actions.className = 'flex flex-wrap items-center gap-2';

                const status = document.createElement('span');
                status.className = asset.asset_approval_status === 'approved' ?
                    'text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2' :
                    asset.asset_approval_status === 'rejected' ?
                    'text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2' :
                    'text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2';

                status.textContent = getAssetStatus(asset);

                actions.appendChild(status);

                if (asset.asset_approval_status !== 'approved') {
                    actions.appendChild(
                        createAssetActionButton(
                            'اعتماد المرفق',
                            'approved',
                            asset,
                            sectionKey
                        )
                    );
                }

                if (asset.asset_approval_status !== 'rejected') {
                    actions.appendChild(
                        createAssetActionButton(
                            'رفض المرفق',
                            'rejected',
                            asset,
                            sectionKey
                        )
                    );
                }

                if (asset.asset_approval_status === 'approved') {
                    actions.appendChild(
                        createExtractionButton(asset, sectionKey)
                    );
                }

                actions.appendChild(
                    createDeleteAssetButton(asset, sectionKey)
                );

                item.append(information, actions);

                if (asset.asset_approval_status === 'approved') {
                    const extractionContainer = document.createElement('div');
                    extractionContainer.dataset.extractionContainer = asset.id;
                    extractionContainer.className = 'space-y-3';

                    item.appendChild(extractionContainer);
                }

                list.appendChild(item);
            });

            updateProgress();
        }

        async function updateAssetApproval(asset, decision, sectionKey, button) {
            if (!assetsApprovalUrl || !csrfToken) {
                alert('تعذر تحديد إعدادات اعتماد المرفق.');
                return;
            }

            const url = assetsApprovalUrl.replace(
                '__ASSET__',
                encodeURIComponent(asset.id)
            );

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-not-allowed');

            try {
                const response = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        status: decision
                    })
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'تعذر تحديث حالة المرفق.'
                    );
                }

                const updatedAsset = result.data ?.asset;

                if (!updatedAsset) {
                    throw new Error('لم تصل بيانات المرفق بعد تحديث حالته.');
                }

                const assets = savedAssets.get(sectionKey) || [];

                const index = assets.findIndex(
                    (item) => String(item.id) === String(updatedAsset.id)
                );

                if (index !== -1) {
                    assets[index] = updatedAsset;
                    savedAssets.set(sectionKey, assets);
                }

                renderAssets(sectionKey);

                const panel = page.querySelector(`#panel-${sectionKey}`);
                const section = panel ?.querySelector('[data-brand-assets-section]');

                if (section) {
                    setAssetStatus(
                        section,
                        result.message || 'تم تحديث حالة المرفق بنجاح.',
                        'success'
                    );
                }

            } catch (error) {
                console.error('Brand asset approval error:', error);

                alert(error.message || 'حدث خطأ أثناء مراجعة المرفق.');

                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
            }
        }

        function confirmDeleteAsset(asset) {
            return new Promise((resolve) => {
                const overlay = document.createElement('div');

                overlay.className =
                    'fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/50 p-4';

                overlay.innerHTML = `
                    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-200 p-6"
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="delete-asset-title"
                         dir="rtl">

                        <div class="flex items-center gap-3 mb-5">
                            <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                                <i class="fas fa-trash-alt text-lg"></i>
                            </div>

                            <div>
                                <h3 id="delete-asset-title"
                                    class="text-base font-extrabold text-misbar-navy">
                                    تأكيد حذف المرفق
                                </h3>
                                <p class="text-xs text-slate-400 mt-1">
                                    يرجى مراجعة تفاصيل الحذف
                                </p>
                            </div>
                        </div>

                        <p class="text-sm text-slate-600 leading-7 mb-3">
                            هل أنت متأكد من رغبتك في حذف هذا المرفق؟
                        </p>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 mb-4">
                            <p class="text-sm font-bold text-slate-700 break-all"></p>
                        </div>

                        <p class="text-xs text-red-600 leading-6 mb-6">
                            تنبيه: سيتم حذف المرفق والمعلومات المستخرجة المرتبطة به، ولا يمكن التراجع عن هذا الإجراء.
                        </p>

                        <div class="flex items-center gap-3">
                            <button type="button"
                                    data-delete-confirm
                                    class="flex-1 px-4 py-3 rounded-xl bg-red-600 text-white text-sm font-bold hover:bg-red-700 transition">
                                تأكيد الحذف
                            </button>

                            <button type="button"
                                    data-delete-cancel
                                    class="flex-1 px-4 py-3 rounded-xl border border-slate-300 bg-white text-slate-600 text-sm font-bold hover:bg-slate-50 transition">
                                إلغاء
                            </button>
                        </div>
                    </div>
                `;

                const fileName = overlay.querySelector('.rounded-xl.bg-slate-50 p');
                fileName.textContent = asset.original_name || 'ملف بدون اسم';

                const confirmButton = overlay.querySelector('[data-delete-confirm]');
                const cancelButton = overlay.querySelector('[data-delete-cancel]');

                function close(result) {
                    document.removeEventListener('keydown', handleKeydown);
                    overlay.remove();
                    resolve(result);
                }

                function handleKeydown(event) {
                    if (event.key === 'Escape') {
                        close(false);
                    }
                }

                confirmButton.addEventListener('click', () => close(true));
                cancelButton.addEventListener('click', () => close(false));

                overlay.addEventListener('click', (event) => {
                    if (event.target === overlay) {
                        close(false);
                    }
                });

                document.addEventListener('keydown', handleKeydown);

                document.body.appendChild(overlay);
                cancelButton.focus();
            });
        }


        async function deleteAsset(asset, sectionKey, button) {
            if (!assetsApprovalUrl || !csrfToken) {
                alert('تعذر تحديد إعدادات حذف المرفق.');
                return;
            }

            const confirmed = await confirmDeleteAsset(asset);

            if (!confirmed) return;

            const url = assetsApprovalUrl.replace(
                '__ASSET__/approval',
                encodeURIComponent(asset.id)
            );

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-not-allowed');
            button.textContent = 'جارٍ الحذف...';

            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'تعذر حذف المرفق.'
                    );
                }

                const assets = savedAssets.get(sectionKey) || [];

                savedAssets.set(
                    sectionKey,
                    assets.filter(
                        (item) => String(item.id) !== String(asset.id)
                    )
                );

                renderAssets(sectionKey);

                const panel = page.querySelector(`#panel-${sectionKey}`);
                const section = panel ?.querySelector(
                    '[data-brand-assets-section]'
                );

                if (section) {
                    setAssetStatus(
                        section,
                        result.message || 'تم حذف المرفق بنجاح.',
                        'success'
                    );
                }

            } catch (error) {
                console.error('Brand asset deletion error:', error);

                alert(error.message || 'حدث خطأ أثناء حذف المرفق.');

                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
                button.textContent = 'حذف المرفق';
            }
        }

        function getExtractionContainer(assetId) {
            return page.querySelector(
                `[data-extraction-container="${CSS.escape(String(assetId))}"]`
            );
        }

        function findProfileField(sectionKey, fieldKey) {
            const panel = page.querySelector(`#panel-${sectionKey}`);
            if (!panel) return null;

            return Array.from(
                panel.querySelectorAll('[data-profile-field]')
            ).find((field) => field.name === fieldKey) || null;
        }

        function formatExtractionValue(value) {
            if (value === null || value === undefined) return '';

            if (typeof value === 'string') return value;

            if (typeof value === 'object') {
                return JSON.stringify(value, null, 2);
            }

            return String(value);
        }

        function formatSourceReference(reference) {
            if (!reference) return '';

            if (typeof reference === 'string') return reference;

            try {
                return JSON.stringify(reference, null, 2);
            } catch (error) {
                return String(reference);
            }
        }

        function createExtractionText(label, value) {
            const wrapper = document.createElement('div');

            const title = document.createElement('p');
            title.className = 'font-bold text-slate-600 mb-1';
            title.textContent = label;

            const content = document.createElement('p');
            content.className =
                'text-slate-600 bg-white border border-slate-200 rounded-lg p-2 whitespace-pre-wrap break-words leading-6';
            content.textContent = value || 'غير متوفر';

            wrapper.append(title, content);

            return wrapper;
        }

        function renderExtractionSuggestion(asset, sectionKey, suggestion, container) {
            const token = suggestion.approval_token;
            const fieldKey = suggestion.field_key;

            if (!token || !fieldKey) return false;

            const card = document.createElement('div');
            card.className =
                'rounded-xl border border-violet-200 bg-violet-50 p-3 space-y-3';

            const heading = document.createElement('div');
            heading.className = 'font-bold text-violet-800';
            heading.textContent =
                `معلومة مقترحة للحقل: ${fieldKey}`;

            const reason = document.createElement('p');
            reason.className = 'text-xs text-slate-600 leading-6';
            reason.textContent = suggestion.reason ?
                `سبب الاقتراح: ${suggestion.reason}` :
                'راجع المعلومة ومصدرها قبل اعتمادها.';

            const valueLabel = document.createElement('label');
            valueLabel.className = 'block text-xs font-bold text-slate-700';
            valueLabel.textContent = 'القيمة المقترحة (يمكنك تعديلها قبل الاعتماد)';

            const valueInput = document.createElement('textarea');
            valueInput.rows = 3;
            valueInput.className =
                'w-full rounded-lg border border-slate-300 bg-white p-3 text-xs leading-6 focus:border-violet-500 focus:outline-none';
            valueInput.value = formatExtractionValue(
                suggestion.proposed_value ?? suggestion.value ?? suggestion.suggested_value
            );

            valueLabel.appendChild(valueInput);

            const sourceExcerpt = createExtractionText(
                'مقتطف المصدر',
                suggestion.source_excerpt || ''
            );

            const sourceReferenceText = formatSourceReference(
                suggestion.source_reference
            );

            const sourceReference = createExtractionText(
                'مرجع المصدر',
                sourceReferenceText
            );

            const actions = document.createElement('div');
            actions.className = 'flex flex-wrap gap-2';

            const approveButton = document.createElement('button');
            approveButton.type = 'button';
            approveButton.textContent = 'اعتماد المعلومة';
            approveButton.className =
                'px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition';

            const ignoreButton = document.createElement('button');
            ignoreButton.type = 'button';
            ignoreButton.textContent = 'تجاهل';
            ignoreButton.className =
                'px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-600 text-xs font-bold hover:bg-slate-100 transition';

            approveButton.addEventListener('click', async() => {
                const approvedValue = valueInput.value.trim();

                if (!approvedValue) {
                    alert('أدخل القيمة التي تريد اعتمادها أولًا.');
                    valueInput.focus();
                    return;
                }

                await approveExtraction(
                    asset,
                    sectionKey,
                    fieldKey,
                    token,
                    approvedValue,
                    card,
                    approveButton
                );
            });

            ignoreButton.addEventListener('click', () => {
                card.remove();
            });

            actions.append(approveButton, ignoreButton);

            card.append(
                heading,
                reason,
                valueLabel,
                sourceExcerpt,
                sourceReference,
                actions
            );

            container.appendChild(card);

            return true;
        }

        async function extractAssetInformation(asset, sectionKey, button) {
            if (!csrfToken) {
                alert('تعذر تحديد إعدادات الاتصال بالخادم.');
                return;
            }

            if (asset.asset_approval_status !== 'approved') {
                alert('يجب اعتماد المرفق أولًا قبل استخراج المعلومات منه.');
                return;
            }

            const url = getAssetEndpoint(asset.id, 'extract');

            if (!url) {
                alert('تعذر تحديد رابط استخراج المعلومات.');
                return;
            }

            const container = getExtractionContainer(asset.id);

            if (!container) {
                alert('تعذر العثور على مساحة عرض نتائج التحليل.');
                return;
            }

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-not-allowed');
            button.textContent = 'جارٍ التحليل...';

            container.replaceChildren();

            const loading = document.createElement('p');
            loading.className = 'text-xs text-violet-700';
            loading.textContent = 'جارٍ تحليل المرفق واستخراج المعلومات...';
            container.appendChild(loading);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    const message = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(
                        message || 'تعذر استخراج المعلومات من المرفق.'
                    );
                }

                const suggestions =
                    result.data ?.suggestions ||
                    result.suggestions || [];

                container.replaceChildren();

                const heading = document.createElement('p');
                heading.className = 'font-bold text-violet-800';
                heading.textContent = 'نتائج استخراج المعلومات';

                container.appendChild(heading);

                if (!Array.isArray(suggestions) || suggestions.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'text-xs text-slate-500';
                    empty.textContent =
                        result.message || 'لم يتم العثور على معلومات مقترحة قابلة للمراجعة.';

                    container.appendChild(empty);
                    return;
                }

                let renderedCount = 0;

                suggestions.forEach((suggestion) => {
                    const rendered = renderExtractionSuggestion(
                        asset,
                        sectionKey,
                        suggestion,
                        container
                    );

                    if (rendered) renderedCount++;
                });

                if (renderedCount === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'text-xs text-amber-700';
                    empty.textContent =
                        'وصلت نتائج التحليل، لكن لم تتضمن رموز اعتماد صالحة للمقترحات.';

                    container.appendChild(empty);
                }

            } catch (error) {
                console.error('Brand asset extraction error:', error);

                container.replaceChildren();

                const errorMessage = document.createElement('p');
                errorMessage.className = 'text-xs text-red-700';
                errorMessage.textContent =
                    error.message || 'حدث خطأ أثناء تحليل المرفق.';

                container.appendChild(errorMessage);

            } finally {
                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
                button.textContent = 'استخراج المعلومات';
            }
        }

        async function approveExtraction(
            asset,
            sectionKey,
            fieldKey,
            approvalToken,
            approvedValue,
            card,
            button
        ) {
            const url = getAssetEndpoint(asset.id, 'extractions/approve');

            if (!url || !csrfToken) {
                alert('تعذر تحديد رابط اعتماد المعلومات.');
                return;
            }

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-not-allowed');
            button.textContent = 'جارٍ الاعتماد...';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        approval_token: approvalToken,
                        approved_value: approvedValue
                    })
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    const message = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(
                        message || 'تعذر اعتماد المعلومة المستخرجة.'
                    );
                }

                const field = findProfileField(sectionKey, fieldKey);

                if (field) {
                    field.value = approvedValue;

                    field.dispatchEvent(
                        new Event('input', { bubbles: true })
                    );

                    field.dispatchEvent(
                        new Event('change', { bubbles: true })
                    );
                }

                card.replaceChildren();

                const success = document.createElement('p');
                success.className =
                    'text-xs text-emerald-700 font-bold leading-6';
                success.textContent =
                    'تم اعتماد المعلومة وحفظ مصدرها. أُضيفت القيمة إلى حقل القسم، ولم يُعتمد القسم نفسه بعد.';

                card.appendChild(success);

                updateProgress();

            } catch (error) {
                console.error('Brand extraction approval error:', error);

                alert(error.message || 'حدث خطأ أثناء اعتماد المعلومة.');

                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
                button.textContent = 'اعتماد المعلومة';
            }
        }

        async function loadSectionAssets(sectionKey) {
            const panel = page.querySelector(`#panel-${sectionKey}`);
            if (!panel) return;

            const section = panel.querySelector('[data-brand-assets-section]');
            if (!section) return;

            if (!assetsIndexUrl) {
                setAssetStatus(
                    section,
                    'تعذر تحديد رابط تحميل المرفقات.',
                    'error'
                );
                return;
            }

            setAssetStatus(section, 'جارٍ تحميل الملفات المرفقة...', 'info');

            try {
                const url = new URL(assetsIndexUrl, window.location.origin);
                url.searchParams.set('section', sectionKey);

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'تعذر تحميل الملفات المرفقة بالقسم.'
                    );
                }

                const assets = result.data ?.assets || [];

                savedAssets.set(sectionKey, assets);

                renderAssets(sectionKey);

                setAssetStatus(
                    section,
                    assets.length ?
                    `تم تحميل ${assets.length} مرفق محفوظ.` :
                    'لا توجد ملفات مرفقة محفوظة في هذا القسم.',
                    'success'
                );

            } catch (error) {
                console.error('Brand assets loading error:', error);

                setAssetStatus(
                    section,
                    error.message || 'حدث خطأ أثناء تحميل المرفقات.',
                    'error'
                );
            }
        }

        async function uploadSectionFiles(input) {
            const section = input.closest('[data-brand-assets-section]');
            if (!section) return;

            const files = Array.from(input.files || []);
            if (files.length === 0) return;

            if (!assetsStoreUrl || !csrfToken) {
                setAssetStatus(
                    section,
                    'تعذر تحديد إعدادات رفع الملفات.',
                    'error'
                );
                return;
            }

            const sectionKey =
                input.dataset.sectionKey ||
                section.dataset.brandAssetsSection;

            if (!sectionKey || !sectionNames[sectionKey]) {
                setAssetStatus(
                    section,
                    'القسم المرتبط بالملفات غير صالح.',
                    'error'
                );
                input.value = '';
                return;
            }

            const formData = new FormData();

            files.forEach((file) => {
                formData.append('files[]', file, file.name);
                formData.append('file_sections[]', sectionKey);
            });

            input.disabled = true;

            setAssetStatus(
                section,
                `جارٍ رفع ${files.length} ملف...`,
                'info'
            );

            try {
                const response = await fetch(assetsStoreUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    const validationMessage = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(
                        validationMessage ||
                        `تعذر رفع الملفات. رمز الاستجابة: ${response.status}`
                    );
                }

                const uploadedAssets = result.data ?.assets || [];
                const existingAssets = savedAssets.get(sectionKey) || [];

                savedAssets.set(
                    sectionKey, [...uploadedAssets, ...existingAssets]
                );

                renderAssets(sectionKey);

                setAssetStatus(
                    section,
                    result.message ||
                    `تم رفع ${uploadedAssets.length} ملف بنجاح. الملفات بانتظار المراجعة.`,
                    'success'
                );

                input.value = '';

            } catch (error) {
                console.error('Brand assets upload error:', error);

                setAssetStatus(
                    section,
                    error.message || 'حدث خطأ أثناء رفع الملفات.',
                    'error'
                );

            } finally {
                input.disabled = false;
                updateProgress();
            }
        }

        function removeSuggestion(field) {
            const existing = field.parentElement ?.querySelector(
                '[data-ai-suggestion]'
            );

            if (existing) existing.remove();
        }

        function renderSuggestion(field, suggestion) {
            removeSuggestion(field);

            const wrapper = document.createElement('div');
            wrapper.dataset.aiSuggestion = 'true';

            wrapper.className =
                'mt-2 rounded-xl border border-sky-200 bg-sky-50 p-3 space-y-3';

            const heading = document.createElement('div');
            heading.className = 'text-xs font-bold text-sky-800';
            heading.textContent = 'مقترح من الذكاء الاصطناعي';

            const content = document.createElement('p');
            content.className =
                'text-xs leading-6 text-slate-700 whitespace-pre-wrap';
            content.textContent = String(suggestion.value ?? '');

            const reason = document.createElement('p');
            reason.className = 'text-xs text-slate-500 leading-5';
            reason.textContent = suggestion.reason ?
                `سبب تقديم المقترح: ${suggestion.reason}` :
                '';

            const actions = document.createElement('div');
            actions.className = 'flex flex-wrap gap-2';

            const acceptButton = document.createElement('button');
            acceptButton.type = 'button';
            acceptButton.className =
                'px-3 py-2 rounded-lg bg-sky-600 text-white text-xs font-bold';
            acceptButton.textContent = 'قبول المقترح';

            acceptButton.addEventListener('click', () => {
                field.value = String(suggestion.value ?? '');

                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));

                wrapper.remove();

                setAiStatus(
                    'تمت إضافة المقترح إلى الحقل، ولم يُحفظ في قاعدة البيانات.',
                    'success'
                );
            });

            const ignoreButton = document.createElement('button');
            ignoreButton.type = 'button';
            ignoreButton.className =
                'px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-600 text-xs font-bold';
            ignoreButton.textContent = 'تجاهل المقترح';

            ignoreButton.addEventListener('click', () => {
                wrapper.remove();
            });

            actions.append(acceptButton, ignoreButton);
            wrapper.append(heading, content);

            if (reason.textContent) {
                wrapper.append(reason);
            }

            wrapper.append(actions);
            field.insertAdjacentElement('afterend', wrapper);
        }

        function collectFields(formData) {
            const fields = {};

            tabs.forEach((tab) => {
                const sectionKey = tab.dataset.tab;
                const panel = page.querySelector(`#panel-${sectionKey}`);

                if (!panel) return;

                fields[sectionKey] = {};

                panel.querySelectorAll('[data-profile-field]').forEach((field) => {
                    const fieldKey = field.name;

                    if (!fieldKey) return;

                    fields[sectionKey][fieldKey] = field.value.trim();
                });
            });

            formData.append('fields', JSON.stringify(fields));
        }

        function displaySuggestions(suggestions) {
            let displayed = 0;

            if (!Array.isArray(suggestions)) {
                return displayed;
            }

            suggestions.forEach((suggestion) => {
                const sectionKey = suggestion.section_key;
                const fieldKey = suggestion.field_key;
                const value = suggestion.suggested_value;

                if (!sectionKey ||
                    !fieldKey ||
                    typeof value !== 'string' ||
                    value.trim() === ''
                ) {
                    return;
                }

                const panel = page.querySelector(`#panel-${sectionKey}`);
                if (!panel) return;

                const field = Array.from(
                    panel.querySelectorAll('[data-profile-field]')
                ).find((item) => item.name === fieldKey);

                if (!field || field.value.trim() !== '') return;

                renderSuggestion(field, {
                    value: value.trim(),
                    reason: suggestion.reason || ''
                });

                displayed++;
            });

            return displayed;
        }

        async function analyzeData() {
            if (!aiAnalyzeButton) return;

            const fields = Array.from(
                page.querySelectorAll('[data-profile-field]')
            );

            const filledFields = fields.filter(
                (field) => field.value.trim() !== ''
            );

            if (filledFields.length === 0) {
                setAiStatus(
                    'أدخل بعض البيانات النصية أولًا حتى نتمكن من تحليلها. المرفقات المرفوعة لن تدخل في التحليل قبل اعتمادها.',
                    'warning'
                );
                return;
            }

            const formData = new FormData();
            collectFields(formData);

            const url = page.dataset.aiUrl;

            if (!url || !csrfToken) {
                setAiStatus(
                    'تعذر تحديد إعدادات الاتصال بالخادم.',
                    'error'
                );
                return;
            }

            aiAnalyzeButton.disabled = true;
            aiAnalyzeButton.classList.add('opacity-60', 'cursor-not-allowed');

            setAiStatus(
                'جارٍ إرسال البيانات النصية وتحليلها، يرجى الانتظار...',
                'info'
            );

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const validationMessage = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(
                        validationMessage ||
                        `فشل الطلب. رمز الاستجابة: ${response.status}`
                    );
                }

                if (!result.success) {
                    throw new Error(
                        result.message || 'تعذر إكمال التحليل.'
                    );
                }

                const count = displaySuggestions(result.suggestions || []);

                if (count > 0) {
                    setAiStatus(
                        `اكتمل التحليل. عُرض ${count} اقتراحًا للحقول المناسبة. يمكنك قبول كل اقتراح أو تجاهله.`,
                        'success'
                    );
                } else {
                    setAiStatus(
                        result.message ||
                        'اكتمل التحليل، ولم ينتج اقتراحات جديدة للحقول الفارغة.',
                        'warning'
                    );
                }

            } catch (error) {
                console.error('Brand Profile AI error:', error);

                setAiStatus(
                    error.message || 'حدث خطأ أثناء الاتصال بخدمة التحليل.',
                    'error'
                );

            } finally {
                aiAnalyzeButton.disabled = false;
                aiAnalyzeButton.classList.remove(
                    'opacity-60',
                    'cursor-not-allowed'
                );
            }
        }

        async function approveSection(sectionKey, button, statusElement) {
            const panel = page.querySelector(`#panel-${sectionKey}`);
            if (!panel) return;

            const fields = collectSectionFields(sectionKey);

            if (sectionMatchesApproved(sectionKey)) {
                statusElement.textContent = 'لا توجد تغييرات جديدة؛ القسم معتمد بالفعل ولن يُنشأ إصدار جديد.';
                statusElement.className = 'mt-3 text-sm text-green-700';
                updateSectionApprovalUi(sectionKey);
                return;
            }

            const urls = JSON.parse(page.dataset.approvalUrls || '{}');
            const url = urls[sectionKey];

            if (!url || !csrfToken) {
                statusElement.textContent = 'تعذر تحديد رابط الاعتماد.';
                statusElement.className = 'mt-3 text-sm text-red-600';
                return;
            }

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-not-allowed');

            statusElement.textContent =
                'جارٍ التحقق من البيانات تمهيدًا لاعتماد القسم...';
            statusElement.className = 'mt-3 text-sm text-sky-700';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ fields })
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    const message = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(message || 'تعذر اعتماد القسم.');
                }

                approvedProfile[sectionKey] = {
                    data: fields,
                    version: result.data.profile_version,
                    approved_at: result.data.approved_at
                };
                profileData[sectionKey] = fields;

                statusElement.textContent = result.data.unchanged ?
                    'القسم مطابق لآخر نسخة معتمدة؛ لم يتم إنشاء إصدار جديد.' :
                    `تم اعتماد التغييرات بنجاح. رقم الإصدار: ${result.data.profile_version}`;
                statusElement.className = 'mt-3 text-sm text-green-700';

                updateSectionApprovalUi(sectionKey);

            } catch (error) {
                statusElement.textContent =
                    error.message || 'حدث خطأ أثناء اعتماد القسم.';
                statusElement.className = 'mt-3 text-sm text-red-600';

            } finally {
                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
            }
        }

        restoreProfileFields();

        panels.forEach((panel) => {
            const sectionKey = panel.id.replace('panel-', '');

            if (!sectionNames[sectionKey]) return;

            const container = document.createElement('div');
            container.className = 'mt-8 border-t border-slate-200 pt-5';

            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'مراجعة بيانات القسم واعتمادها';
            button.className =
                'px-6 py-3 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700 transition';

            const status = document.createElement('p');
            status.className = 'mt-3 text-sm';
            status.setAttribute('aria-live', 'polite');

            approvalControls.set(sectionKey, { button, status });

            button.addEventListener('click', () => {
                approveSection(sectionKey, button, status);
            });

            container.append(button, status);
            panel.appendChild(container);
        });

        tabs.forEach((tab) => {
            updateSectionApprovalUi(tab.dataset.tab);
        });

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => showSection(index));
        });

        if (previousButton) {
            previousButton.addEventListener('click', () => {
                showSection(currentIndex - 1);
            });
        }

        if (nextButton) {
            nextButton.addEventListener('click', () => {
                if (currentIndex === totalSections - 1) {
                    if (canCreateReport() && reportUrl) {
                        window.location.href = reportUrl;
                    }
                    return;
                }

                showSection(currentIndex + 1);
            });
        }

        page.addEventListener('input', (event) => {
            if (event.target.matches('[data-profile-field]')) {
                const panel = event.target.closest('.brand-profile-panel');
                const sectionKey = panel ? panel.id.replace('panel-', '') : null;

                updateProgress();

                if (sectionKey) {
                    updateSectionApprovalUi(sectionKey);
                    scheduleDraftSave(sectionKey);
                }
            }
        });

        page.addEventListener('change', (event) => {
            if (event.target.matches('[data-profile-field]')) {
                const panel = event.target.closest('.brand-profile-panel');
                const sectionKey = panel ? panel.id.replace('panel-', '') : null;
                if (sectionKey) scheduleDraftSave(sectionKey, true);
            }
        });

        page.addEventListener('change', (event) => {
            if (event.target.matches('[data-brand-asset-input]')) {
                uploadSectionFiles(event.target);
            }
        });

        if (aiAnalyzeButton) {
            aiAnalyzeButton.addEventListener('click', analyzeData);
        }

        tabs.forEach((tab) => {
            loadSectionAssets(tab.dataset.tab);
        });

        showSection(0);
        updateProgress();
    });
})();