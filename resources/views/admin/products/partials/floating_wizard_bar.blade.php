@php
    $isAr = app()->getLocale() === 'ar';
    $mode = $mode ?? 'edit'; // 'edit' or 'create'
    $prodId = $productId ?? ($product['id'] ?? null);
    $formId = $formId ?? ($mode === 'edit' ? 'productEditForm' : 'productCreationForm');
@endphp

<!-- Bottom Spacer to prevent content clipping behind floating bar -->
<div style="height: 5.5rem;"></div>

@pushOnce('styles')
<style>
    .wizard-step-pane {
        padding-bottom: 7.5rem !important;
    }
    @media (max-width: 640px) {
        #bzWizardFloatingBar {
            padding: 0.5rem 0.75rem !important;
        }
        #floatingStepIndicator {
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.7rem !important;
        }
        #floatingAutosaveStatus {
            display: none !important;
        }
        #bzWizardFloatingBar .btn {
            padding: 0.35rem 0.65rem !important;
            font-size: 0.7rem !important;
            border-radius: 8px !important;
        }
        #bzWizardFloatingBar .btn span.ctrl-s-hint {
            display: none !important;
        }
    }
</style>
@endPushOnce

<!-- ==========================================================
     PERSISTENT FLOATING REAL-TIME WIZARD ACTION BAR
     ========================================================== -->
<div id="bzWizardFloatingBar" 
     style="position: fixed; bottom: 0; left: 0; right: 0; z-index: 999; background: rgba(2, 19, 31, 0.94); backdrop-filter: blur(16px); border-top: 1px solid rgba(255, 255, 255, 0.12); box-shadow: 0 -10px 35px rgba(0, 0, 0, 0.4); padding: 0.85rem 1.5rem; transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    
    <div style="max-width: 1440px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
        
        <!-- Left: Step Info Pill & Live Auto-Save Status -->
        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            
            <!-- Active Step Indicator Capsule -->
            <div style="display: flex; align-items: center; gap: 0.5rem; background: rgba(255, 255, 255, 0.08); padding: 0.35rem 0.85rem; border-radius: 9999px; border: 1px solid rgba(255, 255, 255, 0.12);">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #67B34A; box-shadow: 0 0 8px #67B34A;" id="floatingStepDot"></span>
                <span style="font-size: 0.75rem; font-family: monospace; font-weight: 800; color: #fff; letter-spacing: 0.03em;" id="floatingStepIndicator">
                    {{ $isAr ? 'الخطوة 1 من 7: الرمز والتصنيف' : 'STEP 1 OF 7: SKU & Category' }}
                </span>
            </div>

            <!-- Real-Time Auto-Save Status Badge (Clickable when errors occur) -->
            <div id="floatingAutosaveStatus" 
                 onclick="openValidationErrorsInspector()"
                 title="{{ $isAr ? 'حالة الحفظ الفوري (اضغط لعرض الأخطاء إن وجدت)' : 'Autosave Status (Click to view errors if any)' }}"
                 style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.75rem; font-family: monospace; font-weight: 700; color: #94a3b8; background: rgba(255, 255, 255, 0.05); padding: 0.35rem 0.8rem; border-radius: 9999px; border: 1px solid rgba(255, 255, 255, 0.08); transition: all 0.25s ease;">
                <i class="fa-solid fa-cloud-check text-emerald-400" id="floatingAutosaveIcon"></i>
                <span id="floatingAutosaveText">{{ $isAr ? 'جميع التعديلات محفوظة' : 'All changes saved' }}</span>
            </div>

        </div>

        <!-- Right: Step-by-Step Action Controls -->
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            
            <!-- Validation Errors Button (Visible when errors exist) -->
            <button type="button" 
                    id="floatingBtnValidationErrors" 
                    onclick="openValidationErrorsInspector()" 
                    class="btn btn-sm" 
                    style="border-radius: 12px; font-weight: 800; padding: 0.45rem 1rem; background: rgba(239, 68, 68, 0.2); border: 1.5px solid rgba(239, 68, 68, 0.6); color: #EF4444; display: none; box-shadow: 0 0 15px rgba(239, 68, 68, 0.25);"
                    title="{{ $isAr ? 'عرض وتصحيح أخطاء الإدخال' : 'Review & Correct Validation Errors' }}">
                <i class="fa-solid fa-triangle-exclamation mr-1 ml-1 text-rose-500"></i>
                <span id="floatingValidationBtnLabel">{{ $isAr ? 'أخطاء التحقق' : 'Validation Errors' }}</span>
                <span id="floatingValidationCountBadge" style="background: #EF4444; color: #fff; font-size: 0.65rem; padding: 0.1rem 0.45rem; border-radius: 9999px; margin-inline-start: 0.35rem; font-family: monospace;">0</span>
            </button>
            
            <!-- Previous Step Button -->
            <button type="button" 
                    id="floatingBtnPrev" 
                    onclick="navigateStep(-1)" 
                    class="btn btn-secondary btn-sm" 
                    style="border-radius: 12px; font-weight: 700; padding: 0.45rem 0.9rem; display: none; background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.15); color: #fff;">
                <i class="fa-solid fa-arrow-left {{ $isAr ? 'fa-flip-horizontal' : '' }} mr-1 ml-1"></i>
                <span>{{ $isAr ? 'الخطوة السابقة' : 'Previous Step' }}</span>
            </button>

            <!-- Live Product Preview Button -->
            <button type="button" 
                    onclick="openLiveProductPreview()" 
                    class="btn btn-sm" 
                    style="border-radius: 12px; font-weight: 700; padding: 0.45rem 0.9rem; background: rgba(42, 143, 194, 0.15); border: 1px solid rgba(42, 143, 194, 0.4); color: #2A8FC2;">
                <i class="fa-solid fa-eye mr-1 ml-1"></i>
                <span>{{ $isAr ? 'معاينة حية' : 'Live Preview' }}</span>
            </button>

            <!-- Quick Save Active Step Button (Ctrl+S) -->
            <button type="button" 
                    id="floatingBtnQuickSave" 
                    onclick="quickSaveCurrentStep(false, false)" 
                    class="btn btn-sm" 
                    style="border-radius: 12px; font-weight: 800; padding: 0.45rem 1rem; background: rgba(103, 179, 74, 0.18); border: 1.5px solid rgba(103, 179, 74, 0.5); color: #B8D98A;"
                    title="{{ $isAr ? 'حفظ فوري للخطوة الحالية (Ctrl+S)' : 'Instant Save Active Step (Ctrl+S)' }}">
                <i class="fa-solid fa-floppy-disk mr-1 ml-1" id="floatingQuickSaveIcon"></i>
                <span id="floatingQuickSaveLabel">{{ $isAr ? 'حفظ الخطوة الحالية' : 'Save Step' }}</span>
                <span class="ctrl-s-hint" style="font-size: 0.65rem; opacity: 0.65; margin-inline-start: 0.25rem; font-family: monospace;">(Ctrl+S)</span>
            </button>

            <!-- Save & Next Step Button -->
            <button type="button" 
                    id="floatingBtnSaveNext" 
                    onclick="quickSaveCurrentStep(true, false)" 
                    class="btn btn-primary btn-sm" 
                    style="border-radius: 12px; font-weight: 800; padding: 0.45rem 1.15rem; background: linear-gradient(135deg, #0A4F78, #2A8FC2); border: 1px solid rgba(255,255,255,0.15); box-shadow: 0 4px 15px rgba(10, 79, 120, 0.45); color: #fff;">
                <span id="floatingSaveNextLabel">{{ $isAr ? 'حفظ والخطوة التالية' : 'Save & Next Step' }}</span>
                <i class="fa-solid fa-arrow-right {{ $isAr ? 'fa-flip-horizontal' : '' }} mr-1 ml-1"></i>
            </button>

            <!-- Final Publish Formulation Button (Visible on Step 7) -->
            <button type="button" 
                    id="floatingBtnFinalPublish" 
                    onclick="submitFinalProductForm()" 
                    class="btn btn-success btn-sm" 
                    style="border-radius: 12px; font-weight: 900; padding: 0.45rem 1.25rem; background: linear-gradient(135deg, #4d8736, #67B34A); border: 1px solid rgba(255,255,255,0.2); box-shadow: 0 4px 15px rgba(103, 179, 74, 0.4); color: #fff; display: none;">
                <i class="fa-solid fa-circle-check mr-1.5 ml-1.5"></i>
                <span>{{ $isAr ? 'اعتماد ونشر المستحضر' : 'Finalize & Publish' }}</span>
            </button>

        </div>
    </div>
</div>

<!-- Floating Notification Toast -->
<div id="bzSaveToast" 
     style="position: fixed; top: 1.5rem; inset-inline-end: 1.5rem; z-index: 10001; transform: translateY(-150%); opacity: 0; transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1); pointer-events: none;">
    <div style="background: rgba(2, 19, 31, 0.95); backdrop-filter: blur(12px); border: 1px solid #67B34A; color: #fff; padding: 0.75rem 1.25rem; border-radius: 1rem; box-shadow: 0 15px 35px rgba(0,0,0,0.35); display: flex; align-items: center; gap: 0.75rem;">
        <span style="width: 28px; height: 28px; border-radius: 50%; background: rgba(103, 179, 74, 0.2); color: #67B34A; display: flex; align-items: center; justify-content: center; font-size: 13px;">
            <i class="fa-solid fa-check" id="bzToastIcon"></i>
        </span>
        <div>
            <div style="font-weight: 800; font-size: 0.825rem;" id="bzToastTitle">{{ $isAr ? 'تم الحفظ بنجاح' : 'Saved Successfully' }}</div>
            <div style="font-size: 0.725rem; color: #94a3b8;" id="bzToastMsg">{{ $isAr ? 'تم تحديث الخطوة وحفظ البيانات في قاعدة البيانات.' : 'Step data updated in database.' }}</div>
        </div>
    </div>
</div>

<script>
    // ==========================================================
    // FLOATING ACTION BAR & REAL-TIME SAVE ENGINE
    // ==========================================================
    let bzWizardMode = '{{ $mode }}';
    let bzActiveProductId = {{ $prodId ? (int)$prodId : 'null' }};
    const bzFormId = '{{ $formId }}';
    const bzIsAr = {{ $isAr ? 'true' : 'false' }};

    const bzStepNames = {
        1: { en: 'SKU & Category', ar: 'الرمز والتصنيف' },
        2: { en: 'EN & AR Content', ar: 'المحتوى ثنائي اللغة' },
        3: { en: 'Pricing & Taxes', ar: 'الأسعار والضرائب' },
        4: { en: 'Assets & Media', ar: 'الصور والوسائط' },
        5: { en: 'Clinical Data', ar: 'الأبحاث والجرعات' },
        6: { en: 'Page & Sections Studio', ar: 'تخصيص الأقسام وباقات الخصم' },
        7: { en: 'Stock & Final Review', ar: 'المخزون والمراجعة النهائية' },
    };

    // Update Floating Bar UI when step changes
    function syncFloatingBarUI(step) {
        const stepDot = document.getElementById('floatingStepDot');
        const stepInd = document.getElementById('floatingStepIndicator');
        const btnPrev = document.getElementById('floatingBtnPrev');
        const btnSaveNext = document.getElementById('floatingBtnSaveNext');
        const btnFinal = document.getElementById('floatingBtnFinalPublish');

        const stepName = bzIsAr ? (bzStepNames[step]?.ar || '') : (bzStepNames[step]?.en || '');
        if (stepInd) {
            stepInd.textContent = bzIsAr 
                ? `الخطوة ${step} من 7: ${stepName}` 
                : `STEP ${step} OF 7: ${stepName}`;
        }

        if (btnPrev) btnPrev.style.display = (step > 1) ? 'inline-flex' : 'none';
        if (btnSaveNext) btnSaveNext.style.display = (step < 7) ? 'inline-flex' : 'none';
        if (btnFinal) btnFinal.style.display = (step === 7) ? 'inline-flex' : 'none';
    }

    // Clean & Sanitize Error Messages (Zero Raw SQL / System Internals shown to Customer)
    function sanitizeErrorMessage(msg) {
        if (!msg || typeof msg !== 'string') {
            return bzIsAr ? 'يرجى مراجعة وتصحيح الحقول المطلوبة للمستحضر.' : 'Please review and correct required formulation fields.';
        }

        // Intercept any SQL, PDO, Query, or stack trace leaks
        if (/SQLSTATE|Integrity constraint|cannot be null|PDOException|QueryException|Connection:|select \*|insert into/i.test(msg)) {
            const colMatch = msg.match(/Column '([^']+)' cannot be null/i);
            if (colMatch && colMatch[1]) {
                const colName = colMatch[1];
                const friendlyLabel = (window.bzFieldMap && window.bzFieldMap[colName]?.label) || colName;
                return bzIsAr 
                    ? `يرجى تحديد حقل «${friendlyLabel}» لإتمام حفظ بيانات المستحضر.`
                    : `Please select the required field [${friendlyLabel}] to save formulation.`;
            }
            if (/Duplicate entry/i.test(msg)) {
                return bzIsAr
                    ? 'رمز المنتج (SKU) أو الباركود مستخدم مسبقاً. يرجى اختيار رمز فريد.'
                    : 'The SKU or Barcode is already in use. Please provide a unique value.';
            }
            return bzIsAr 
                ? 'يرجى استكمال الحقول الإلزامية الأساسية للمستحضر قبل المتابعة.'
                : 'Please complete all required fields before proceeding.';
        }

        return msg;
    }
    window.sanitizeErrorMessage = sanitizeErrorMessage;

    // Strict Numeric Input Filter (Blocks letters, allows only digits & single decimal)
    window.bzEnforceNumberKey = function(e, input, allowDecimal = true) {
        const allowedKeys = ['Backspace', 'Tab', 'Enter', 'Escape', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
        if (allowedKeys.includes(e.key) || (e.ctrlKey || e.metaKey)) {
            return true;
        }

        if (allowDecimal && (e.key === '.' || e.key === ',')) {
            if (!input.value.includes('.')) {
                return true;
            }
            e.preventDefault();
            return false;
        }

        if (/^[0-9]$/.test(e.key)) {
            return true;
        }

        e.preventDefault();
        return false;
    };

    // Immediate Sanitization on Input and Paste
    window.bzSanitizeNumberField = function(input, allowDecimal = true) {
        if (!input) return;
        let val = input.value;
        if (allowDecimal) {
            val = val.replace(/[^0-9.]/g, '');
            const parts = val.split('.');
            if (parts.length > 2) {
                val = parts[0] + '.' + parts.slice(1).join('');
            }
        } else {
            val = val.replace(/[^0-9]/g, '');
        }
        if (val !== input.value) {
            input.value = val;
        }
    };

    // Update Auto-save badge
    function updateFloatingStatusBadge(state, text = '') {
        const badge = document.getElementById('floatingAutosaveStatus');
        const icon = document.getElementById('floatingAutosaveIcon');
        const textEl = document.getElementById('floatingAutosaveText');
        const errBtn = document.getElementById('floatingBtnValidationErrors');
        if (!badge || !icon || !textEl) return;

        if (state === 'saved') {
            badge.style.borderColor = 'rgba(103, 179, 74, 0.4)';
            badge.style.color = '#B8D98A';
            badge.style.cursor = 'default';
            icon.className = 'fa-solid fa-cloud-check text-emerald-400';
            textEl.textContent = text || (bzIsAr ? 'تم الحفظ في قاعدة البيانات' : 'Saved to database');
            if (errBtn) errBtn.style.display = 'none';
        } else if (state === 'saving') {
            badge.style.borderColor = 'rgba(42, 143, 194, 0.4)';
            badge.style.color = '#38bdf8';
            badge.style.cursor = 'default';
            icon.className = 'fa-solid fa-spinner fa-spin text-sky-400';
            textEl.textContent = text || (bzIsAr ? 'جاري الحفظ الفوري...' : 'Saving in real-time...');
        } else if (state === 'unsaved') {
            badge.style.borderColor = 'rgba(245, 158, 11, 0.4)';
            badge.style.color = '#fbbf24';
            badge.style.cursor = 'default';
            icon.className = 'fa-solid fa-circle-dot text-amber-400';
            textEl.textContent = text || (bzIsAr ? 'تعديلات غير محفوظة' : 'Unsaved changes');
        } else if (state === 'error') {
            badge.style.borderColor = 'rgba(239, 68, 68, 0.55)';
            badge.style.color = '#f87171';
            badge.style.cursor = 'pointer';
            icon.className = 'fa-solid fa-triangle-exclamation text-rose-400';
            const cleanText = sanitizeErrorMessage(text);
            textEl.textContent = cleanText || (bzIsAr ? 'تعذر الحفظ (اضغط للمراجعة)' : 'Save error (Click to Review)');
            if (errBtn) errBtn.style.display = 'inline-flex';
        }
    }

    // Open & reveal the Validation Errors Inspector section
    function openValidationErrorsInspector() {
        const card = document.getElementById('bzValidationInspectorCard');
        const content = document.getElementById('bzValidationErrorsContent');
        const icon = document.getElementById('bzValidationToggleIcon');
        const label = document.getElementById('bzValidationToggleLabel');
        if (card) {
            card.style.display = 'block';
            if (content) content.style.display = 'block';
            if (icon) icon.className = 'fa-solid fa-chevron-up';
            if (label) label.textContent = bzIsAr ? 'طي / إخفاء القائمة' : 'Collapse List';
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    // Show floating toast
    function showFloatingToast(title, msg, isSuccess = true) {
        const toast = document.getElementById('bzSaveToast');
        const titleEl = document.getElementById('bzToastTitle');
        const msgEl = document.getElementById('bzToastMsg');
        const iconEl = document.getElementById('bzToastIcon');
        if (!toast) return;

        if (titleEl) titleEl.textContent = title;
        if (msgEl) msgEl.textContent = msg;
        if (iconEl) {
            iconEl.className = isSuccess ? 'fa-solid fa-check text-emerald-400' : 'fa-solid fa-xmark text-rose-400';
        }

        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';

        setTimeout(() => {
            toast.style.transform = 'translateY(-150%)';
            toast.style.opacity = '0';
        }, 3200);
    }

    // Core Step-by-Step Auto-Save Engine
    let isSavingStep = false;
    // A save requested while another one is in flight is queued, never dropped:
    // on the content and pricing steps the background autosave is usually running
    // when the user presses Save, and dropping that press left no save and no message.
    let bzQueuedSave = null;
    let bzLastSuccessToastAt = 0;
    async function quickSaveCurrentStep(andNext = false, isSilent = false) {
        if (isSavingStep) {
            bzQueuedSave = {
                andNext: andNext || (bzQueuedSave ? bzQueuedSave.andNext : false),
                isSilent: isSilent && (bzQueuedSave ? bzQueuedSave.isSilent : true),
            };
            return;
        }

        // If andNext is requested, ensure current step passes client validation
        if (andNext && typeof validateStep === 'function') {
            if (!validateStep(currentStep)) {
                return;
            }
        }

        const form = document.getElementById(bzFormId);
        if (!form) return;

        isSavingStep = true;
        updateFloatingStatusBadge('saving');

        const quickIcon = document.getElementById('floatingQuickSaveIcon');
        if (quickIcon && !isSilent) quickIcon.className = 'fa-solid fa-spinner fa-spin mr-1 ml-1';

        try {
            const formData = new FormData(form);
            if (typeof window.bzPackSectionSettingsPayload === 'function') {
                window.bzPackSectionSettingsPayload(form, formData, false);
            }
            formData.delete('_method');
            formData.append('step', currentStep);
            formData.append('_token', '{{ csrf_token() }}');

            // If in create mode and no product record exists yet, create draft on Step 1
            let targetUrl = '';
            if (bzWizardMode === 'create' && !bzActiveProductId) {
                targetUrl = '{{ route("admin.products.auto-create-draft") }}';
            } else {
                targetUrl = `/admin/products/${bzActiveProductId}/auto-save-step`;
            }

            const response = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                if (data.errors && typeof window.renderValidationErrors === 'function') {
                    window.renderValidationErrors(data.errors);
                    const errCount = Object.keys(data.errors).length;
                    const errBtn = document.getElementById('floatingBtnValidationErrors');
                    const errCountEl = document.getElementById('floatingValidationCountBadge');
                    if (errBtn) errBtn.style.display = 'inline-flex';
                    if (errCountEl) errCountEl.textContent = errCount;
                }
                const firstErr = data.errors ? Object.values(data.errors)[0] : null;
                const errDetail = Array.isArray(firstErr) ? firstErr[0] : (typeof firstErr === 'string' ? firstErr : '');
                throw new Error(errDetail || data.message || (bzIsAr ? 'حدث خطأ أثناء فحص وحفظ بيانات الخطوة.' : 'Validation error while saving step.'));
            }

            // If draft was just created, upgrade wizard context to edit mode
            if (data.product_id && !bzActiveProductId) {
                bzActiveProductId = data.product_id;
                bzWizardMode = 'edit';
                // The record is stored as a draft, so the publication select has to say Draft
                // instead of keeping a value the saved record does not have.
                if (data.status) {
                    const statusSelect = form.querySelector('select[name="status"]');
                    if (statusSelect) statusSelect.value = data.status;
                }
                if (data.edit_url) {
                    window.history.replaceState({ path: data.edit_url }, '', data.edit_url);
                }
                form.action = `/admin/products/${bzActiveProductId}`;
                // Add hidden PUT method for standard submits
                if (!form.querySelector('input[name="_method"]')) {
                    const putInput = document.createElement('input');
                    putInput.type = 'hidden';
                    putInput.name = '_method';
                    putInput.value = 'PUT';
                    form.appendChild(putInput);
                }
            }

            // If Step 3 and taxInfo returned, update pricing display
            if (data.taxInfo && typeof updatePricingDisplayFromTaxInfo === 'function') {
                updatePricingDisplayFromTaxInfo(data.taxInfo);
            }

            // If Step 4 and image info returned, update gallery count badge and reset staged inputs
            if (currentStep === 4 && data.gallery_count !== undefined) {
                const countBadge = document.getElementById('galleryCountBadge');
                if (countBadge) countBadge.textContent = `${data.gallery_count} ${bzIsAr ? 'صور مسجلة' : 'Saved Photos'}`;
                if (typeof clearNewGalleryFiles === 'function') {
                    clearNewGalleryFiles();
                }
                const remContainer = document.getElementById('removedGalleryInputsContainer');
                if (remContainer) remContainer.innerHTML = '';
            }

            // Mark wizard indicator completed
            const stepEl = document.querySelector(`.wizard-step[data-step="${currentStep}"]`);
            if (stepEl) stepEl.classList.add('completed');

            updateFloatingStatusBadge('saved', `${bzIsAr ? 'تم الحفظ بنجاح في' : 'Saved successfully at'} ${data.saved_at || new Date().toLocaleTimeString()}`);

            // Every save confirms with the same toast the rest of the admin uses, so an
            // automatic save can no longer look like "only a timestamp" with no message.
            const bzToastTitle = bzIsAr ? `تم حفظ الخطوة ${currentStep} بنجاح` : `Step ${currentStep} Saved Successfully`;
            const bzToastMsg = data.message || (bzIsAr ? 'تم تحديث البيانات في قاعدة البيانات.' : 'Changes committed to database.');
            const bzNow = Date.now();
            // One confirmation per save burst: an automatic save repeats at most every 15s,
            // and no save re-announces itself within 2s of the previous message.
            const bzQuiet = (isSilent && (bzNow - bzLastSuccessToastAt) < 15000)
                || (bzNow - bzLastSuccessToastAt) < 2000;
            if (!bzQuiet) {
                bzLastSuccessToastAt = bzNow;
                if (window.toast && typeof window.toast.success === 'function') {
                    window.toast.success(bzToastMsg, bzToastTitle);
                } else {
                    showFloatingToast(bzToastTitle, bzToastMsg);
                }
            }

            // If requested, advance to next step smoothly
            if (andNext && currentStep < totalSteps) {
                setStep(currentStep + 1);
            }

        } catch (err) {
            console.error('Step Auto-Save Error:', err);
            const cleanErr = sanitizeErrorMessage(err.message);
            updateFloatingStatusBadge('error', cleanErr);
            // A failed save is never silent: the user must not believe the step was stored.
            if (window.toast && typeof window.toast.error === 'function') {
                window.toast.error(cleanErr, bzIsAr ? 'تعذر حفظ الخطوة' : 'Step Not Saved');
            } else {
                showFloatingToast(
                    bzIsAr ? 'تنبيه في حفظ البيانات' : 'Save Notice',
                    cleanErr,
                    false
                );
            }
        } finally {
            isSavingStep = false;
            if (quickIcon) quickIcon.className = 'fa-solid fa-floppy-disk mr-1 ml-1';

            if (bzQueuedSave) {
                const queued = bzQueuedSave;
                bzQueuedSave = null;
                setTimeout(() => quickSaveCurrentStep(queued.andNext, queued.isSilent), 60);
            }
        }
    }

    // Auto-bind numeric validation guards to all numeric inputs on page
    function bindAllNumberInputs() {
        document.querySelectorAll('input[type="number"], input[data-type="numeric"]').forEach(input => {
            const step = input.getAttribute('step') || '1';
            const allowDecimal = (step !== '1' && step !== 1);

            input.setAttribute('inputmode', allowDecimal ? 'decimal' : 'numeric');

            input.addEventListener('keydown', (e) => {
                window.bzEnforceNumberKey(e, input, allowDecimal);
            });

            input.addEventListener('input', () => {
                window.bzSanitizeNumberField(input, allowDecimal);
            });

            input.addEventListener('paste', () => {
                setTimeout(() => {
                    window.bzSanitizeNumberField(input, allowDecimal);
                }, 10);
            });
        });
    }
    window.bindAllNumberInputs = bindAllNumberInputs;

    // Submit final form (Step 7) — packs section_settings_json to avoid max_input_vars truncation
    function submitFinalProductForm() {
        const form = document.getElementById(bzFormId);
        if (form) {
            if (typeof window.bzPackSectionSettingsPayload === 'function') {
                window.bzPackSectionSettingsPayload(form, null, true);
            }
            form.submit();
        }
    }

    // Debounced real-time autosave
    let bzAutosaveTimer = null;
    function setupRealTimeAutosave() {
        const form = document.getElementById(bzFormId);
        if (!form) return;

        form.addEventListener('input', (e) => {
            // Ignore file inputs from debounced autosave
            if (e.target.type === 'file') return;

            updateFloatingStatusBadge('unsaved');
            clearTimeout(bzAutosaveTimer);
            bzAutosaveTimer = setTimeout(() => {
                quickSaveCurrentStep(false, true);
            }, 1800);
        });

        form.addEventListener('change', (e) => {
            if (e.target.type === 'checkbox' || e.target.type === 'radio' || e.target.tagName === 'SELECT') {
                updateFloatingStatusBadge('unsaved');
                clearTimeout(bzAutosaveTimer);
                bzAutosaveTimer = setTimeout(() => {
                    quickSaveCurrentStep(false, true);
                }, 1500);
            }
        });
    }

    // Keyboard shortcut (Ctrl+S / Cmd+S)
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            quickSaveCurrentStep(false, false);
        }
    });

    // Hook into existing setStep to sync floating bar
    document.addEventListener('DOMContentLoaded', () => {
        setupRealTimeAutosave();
        bindAllNumberInputs();

        // Also pack section_settings_json on any native form submit (e.g. #btnSubmitForm or Enter)
        const form = document.getElementById(bzFormId);
        if (form) {
            form.addEventListener('submit', () => {
                if (typeof window.bzPackSectionSettingsPayload === 'function') {
                    window.bzPackSectionSettingsPayload(form, null, true);
                }
            });
        }

        const originalSetStep = window.setStep;
        if (typeof originalSetStep === 'function') {
            window.setStep = function(step) {
                originalSetStep(step);
                syncFloatingBarUI(step);
                setTimeout(bindAllNumberInputs, 100);
            };
        }

        // Initialize UI
        if (typeof currentStep !== 'undefined') {
            syncFloatingBarUI(currentStep);
        }
    });
</script>
