<x-filament-panels::page>
    <style>
        .ss-card { border-radius: 1rem; border: 1px solid rgba(148,163,184,0.2); background: white; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
        .dark .ss-card { background: #131b2e; border-color: rgba(148,163,184,0.1); }
        .ss-label { display: block; font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 6px; }
        .ss-select { width: 100%; border-radius: 0.75rem; border: 1px solid #e2e8f0; background: white; color: #1e293b; padding: 0.625rem 0.875rem; font-size: 0.875rem; transition: border-color 0.15s; }
        .ss-select:focus { border-color: #6366f1; outline: none; box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
        .dark .ss-select { background: #0b0f19; border-color: #1e293b; color: #f1f5f9; }
        .ss-input { width: 100%; border-radius: 0.625rem; border: 1px solid #e2e8f0; background: white; color: #1e293b; padding: 0.5rem 0.75rem; font-size: 0.875rem; }
        .ss-input:focus { border-color: #6366f1; outline: none; box-shadow: 0 0 0 2px rgba(99,102,241,0.15); }
        .dark .ss-input { background: #0b0f19; border-color: #1e293b; color: #f1f5f9; }
        .ss-grid { display: grid; grid-template-columns: repeat(1, 1fr); gap: 1rem; }
        @media (min-width: 768px) { .ss-grid { grid-template-columns: repeat(4, 1fr); } }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 0.85s linear infinite;
        }
    </style>

    <div x-data="{ isUploading: false, uploadProgress: 0 }"
         x-on:livewire-upload-start="isUploading = true; uploadProgress = 0"
         x-on:livewire-upload-finish="isUploading = false"
         x-on:livewire-upload-error="isUploading = false; alert('Spreadsheet upload failed. Please verify the file and try again.')"
         x-on:livewire-upload-progress="uploadProgress = $event.detail.progress"
         style="display: flex; flex-direction: column; gap: 1.5rem; position: relative;">

        {{-- ── Full-Screen Backdrop Overlays ────────────────────────────────── --}}
        <div wire:loading.flex wire:target="processClassResults" style="display:none; position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 1.25rem; padding: 2rem 2.5rem; max-width: 440px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);" class="dark:bg-slate-900">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #e0e7ff; color: #4338ca; margin-bottom: 1.25rem;" class="dark:bg-indigo-950 dark:text-indigo-400">
                    <svg class="animate-spin" style="width: 36px; height: 36px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.85;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h3 style="font-size: 1.125rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;" class="dark:text-white">Calculating Class Results</h3>
                <p style="font-size: 0.875rem; color: #64748b; line-height: 1.5; margin: 0;" class="dark:text-slate-400">
                    Computing student scores, competition rankings, averages, and overall class positions. Please wait...
                </p>
            </div>
        </div>

        <div wire:loading.flex wire:target="approveClassResults" style="display:none; position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 1.25rem; padding: 2rem 2.5rem; max-width: 440px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);" class="dark:bg-slate-900">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #dcfce7; color: #059669; margin-bottom: 1.25rem;" class="dark:bg-emerald-950 dark:text-emerald-400">
                    <svg class="animate-spin" style="width: 36px; height: 36px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.85;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h3 style="font-size: 1.125rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;" class="dark:text-white">Releasing Results to Students</h3>
                <p style="font-size: 0.875rem; color: #64748b; line-height: 1.5; margin: 0;" class="dark:text-slate-400">
                    Finalizing official administrative release and enabling student portal access. Please wait...
                </p>
            </div>
        </div>

        <div x-show="isUploading" x-cloak style="position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 1.25rem; padding: 2rem 2.5rem; max-width: 420px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);" class="dark:bg-slate-900">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #e0e7ff; color: #4338ca; margin-bottom: 1.25rem;" class="dark:bg-indigo-950 dark:text-indigo-400">
                    <svg class="animate-spin" style="width: 36px; height: 36px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.85;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h3 style="font-size: 1.125rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;" class="dark:text-white">Uploading Remarks Spreadsheet</h3>
                <p style="font-size: 0.875rem; color: #64748b; margin-bottom: 1rem;" class="dark:text-slate-400">
                    Transferring file to server... <span x-text="uploadProgress + '%'" style="font-weight: 800; color: #4338ca;"></span>
                </p>
                <div style="width: 100%; height: 8px; background: #e2e8f0; border-radius: 9999px; overflow: hidden;" class="dark:bg-slate-800">
                    <div style="height: 100%; background: #4f46e5; transition: width 0.2s;" :style="'width: ' + uploadProgress + '%'"></div>
                </div>
            </div>
        </div>

        <div wire:loading.flex wire:target="uploadFile" style="display:none; position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 1.25rem; padding: 2rem 2.5rem; max-width: 420px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);" class="dark:bg-slate-900">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #e0f2fe; color: #0284c7; margin-bottom: 1.25rem;" class="dark:bg-sky-950 dark:text-sky-400">
                    <svg class="animate-spin" style="width: 36px; height: 36px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.85;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h3 style="font-size: 1.125rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;" class="dark:text-white">Parsing Remarks &amp; Attendance</h3>
                <p style="font-size: 0.875rem; color: #64748b; line-height: 1.5; margin: 0;" class="dark:text-slate-400">
                    Reading spreadsheet records and updating student comments. Please wait...
                </p>
            </div>
        </div>

        <div wire:loading.flex wire:target="traitsFile" style="display:none; position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 1.25rem; padding: 2rem 2.5rem; max-width: 420px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);" class="dark:bg-slate-900">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #ecfdf5; color: #059669; margin-bottom: 1.25rem;" class="dark:bg-emerald-950 dark:text-emerald-400">
                    <svg class="animate-spin" style="width: 36px; height: 36px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.85;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h3 style="font-size: 1.125rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;" class="dark:text-white">Parsing Behavioral Traits Spreadsheet</h3>
                <p style="font-size: 0.875rem; color: #64748b; line-height: 1.5; margin: 0;" class="dark:text-slate-400">
                    Reading spreadsheet records and updating student affective and psychomotor ratings. Please wait...
                </p>
            </div>
        </div>
        {{-- Parameters Header Card --}}
        <div class="ss-card">
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid rgba(148,163,184,0.1);">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="display: flex; height: 2.5rem; width: 2.5rem; align-items: center; justify-content: center; border-radius: 0.75rem; background: rgba(238,242,255,1); color: #4f46e5;">
                            <svg style="width: 20px; height: 20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h2 style="font-size: 1rem; font-weight: 900; color: #0f172a;" class="dark:text-white">Process Class Results</h2>
                            <p style="font-size: 0.75rem; color: #94a3b8;">Review subject status, calculate overall class results, manage teacher remarks &amp; attendance, and finalize admin approval.</p>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(1, 1fr); gap: 1.25rem;" class="sm:grid-cols-3">
                    <div>
                        <label class="ss-label">Academic Session</label>
                        <select wire:model.live="session_id" class="ss-select">
                            <option value="">— Select Session —</option>
                            @foreach($this->sessions as $session)
                                <option value="{{ $session->id }}">{{ $session->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ss-label">Term</label>
                        <select wire:model.live="term_id" @disabled(! $session_id) class="ss-select">
                            <option value="">— Select Term —</option>
                            @foreach($this->terms as $term)
                                <option value="{{ $term->id }}">{{ $term->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ss-label">Classroom</label>
                        <select wire:model.live="classroom_id" @disabled(! $term_id) class="ss-select">
                            <option value="">— Select Class —</option>
                            @foreach($this->classrooms as $classroom)
                                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div wire:loading wire:target="session_id,term_id,classroom_id" style="font-size: 0.8rem; color: #6366f1; font-weight: 700; display: inline-flex; align-items: center; gap: 0.375rem;">
                    <svg class="animate-spin" style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Loading class records...
                </div>
            </div>
        </div>

        @if($session_id && $term_id && $classroom_id)
            @php
                $subjects = $this->subjectStatusList;
                $publishedCount = collect($subjects)->where('is_published', true)->count();
                $totalCount = count($subjects);
                $isFinalized = $this->isClassFinalized;
                $students = $this->studentsList;
                $isApproved = $this->approvalStatus === 'approved';
            @endphp

            {{-- Summary Stats Grid --}}
            <div class="ss-grid">
                <div class="ss-card">
                    <p style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Subject Publishing</p>
                    <p style="font-size: 1.75rem; font-weight: 900; margin-top: 0.5rem; color: #4f46e5;">
                        {{ $publishedCount }} / {{ $totalCount }}
                    </p>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.25rem;">Subjects Published</p>
                </div>

                <div class="ss-card">
                    <p style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Calculation Status</p>
                    <div style="margin-top: 0.5rem;">
                        @if($isFinalized)
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.375rem 0.875rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 800; background: #d1fae5; color: #065f46;">
                                ✓ Scores Calculated
                            </span>
                        @else
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.375rem 0.875rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 800; background: #fef3c7; color: #92400e;">
                                ● Pending Calculation
                            </span>
                        @endif
                    </div>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.25rem;">Overall Totals &amp; Positions</p>
                </div>

                <div class="ss-card">
                    <p style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Admin Release Status</p>
                    <div style="margin-top: 0.5rem;">
                        @if($isApproved)
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.375rem 0.875rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 800; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                ✓ Released to Students
                            </span>
                        @else
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.375rem 0.875rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 800; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">
                                🔒 Pending Admin Approval
                            </span>
                        @endif
                    </div>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.25rem;">Student Portal Visibility</p>
                </div>

                <div class="ss-card" style="display: flex; flex-direction: column; justify-content: center; align-items: flex-start;">
                    <p style="font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-bottom: 0.75rem;">Action</p>
                    <button type="button"
                            wire:click="processClassResults"
                            wire:loading.attr="disabled"
                            wire:target="processClassResults"
                            @disabled($isApproved)
                            style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem 1.25rem; border-radius: 0.75rem; background: {{ $isApproved ? '#94a3b8' : '#4f46e5' }}; color: white; font-size: 0.875rem; font-weight: 800; cursor: {{ $isApproved ? 'not-allowed' : 'pointer' }}; opacity: {{ $isApproved ? '0.65' : '1' }}; border: none; transition: background 0.15s;"
                            @if(!$isApproved) onmouseover="this.style.background='#4338ca'" onmouseout="this.style.background='#4f46e5'" @endif>
                        @if($isApproved)
                            <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Scores Locked (Released)</span>
                        @else
                            <svg wire:loading.remove wire:target="processClassResults" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <svg wire:loading wire:target="processClassResults" class="animate-spin" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="processClassResults">Calculate Class Scores</span>
                            <span wire:loading wire:target="processClassResults">Calculating Scores...</span>
                        @endif
                    </button>
                    @if($isApproved)
                        <span style="font-size: 10px; color: #94a3b8; margin-top: 5px; font-weight: 600;">Revert approval to recalculate.</span>
                    @endif
                    @if($isFinalized && ! $isApproved)
                        <button type="button"
                                wire:click="resetCalculation"
                                wire:confirm="Reset Calculation Status back to Pending? Entered subject scores, remarks, and attendance will be preserved."
                                wire:loading.attr="disabled"
                                wire:target="resetCalculation"
                                style="width: 100%; margin-top: 0.5rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem; padding: 0.5rem 1rem; border-radius: 0.625rem; background: transparent; color: #d97706; border: 1px solid rgba(217, 119, 6, 0.35); font-size: 0.75rem; font-weight: 800; cursor: pointer; transition: background 0.15s;"
                                onmouseover="this.style.background='rgba(245, 158, 11, 0.1)'"
                                onmouseout="this.style.background='transparent'">
                            <svg wire:loading.remove wire:target="resetCalculation" style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            <svg wire:loading wire:target="resetCalculation" class="animate-spin" style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="resetCalculation">Reset to Pending</span>
                            <span wire:loading wire:target="resetCalculation">Resetting...</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════════
                 ADMIN FINAL APPROVAL & RESULT RELEASE SECTION
            ══════════════════════════════════════════════════════════════════ --}}
            @if($this->canApprove)
                <div class="ss-card" style="border: 2px solid {{ $isApproved ? '#10b981' : '#f59e0b' }}; background: {{ $isApproved ? 'rgba(240, 253, 244, 0.5)' : 'rgba(255, 251, 235, 0.5)' }};">
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid rgba(148,163,184,0.2); padding-bottom: 1rem;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="display: flex; height: 2.5rem; width: 2.5rem; align-items: center; justify-content: center; border-radius: 0.75rem; background: {{ $isApproved ? '#10b981' : '#f59e0b' }}; color: white;">
                                    <svg style="width: 20px; height: 20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </div>
                                <div>
                                    <h3 style="font-size: 1rem; font-weight: 900; color: #0f172a;" class="dark:text-white">
                                        Admin Final Approval &amp; Result Release
                                    </h3>
                                    <p style="font-size: 0.75rem; color: #64748b;">
                                        Input total school days opened and resumption date to release results to students.
                                    </p>
                                </div>
                            </div>

                            @if($isApproved)
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <span style="font-size: 0.75rem; color: #065f46; font-weight: 700;">
                                        Approved by {{ $approvedByName ?? 'Admin' }} on {{ $approvedAt ?? '—' }}
                                    </span>
                                    <button type="button" wire:click="unapproveClassResults" wire:confirm="Are you sure you want to revert approval? Results will be hidden from students." wire:loading.attr="disabled" wire:target="unapproveClassResults" style="padding: 0.4rem 0.85rem; border-radius: 0.5rem; background: #ef4444; color: white; font-size: 0.75rem; font-weight: 800; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 0.375rem;">
                                        <svg wire:loading wire:target="unapproveClassResults" class="animate-spin" style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24">
                                            <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="unapproveClassResults">Revert Approval</span>
                                        <span wire:loading wire:target="unapproveClassResults">Reverting...</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(1, 1fr); gap: 1.25rem;" class="sm:grid-cols-3">
                            <div>
                                <label class="ss-label">Times School Opened (Days)</label>
                                <input type="number" wire:model="times_school_opened" placeholder="e.g. 114" min="1" class="ss-input" @disabled($isApproved) style="{{ $isApproved ? 'background: #f1f5f9; cursor: not-allowed; opacity: 0.75;' : '' }}" />
                                @error('times_school_opened') <span style="color:#ef4444;font-size:11px;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="ss-label">Next Term Begins</label>
                                <input type="text" wire:model="next_term_begins" placeholder="e.g. 12th January, 2026" class="ss-input" @disabled($isApproved) style="{{ $isApproved ? 'background: #f1f5f9; cursor: not-allowed; opacity: 0.75;' : '' }}" />
                                @error('next_term_begins') <span style="color:#ef4444;font-size:11px;">{{ $message }}</span> @enderror
                            </div>

                            <div style="display: flex; flex-direction: column; justify-content: flex-end;">
                                <button type="button"
                                        wire:click="approveClassResults"
                                        wire:loading.attr="disabled"
                                        wire:target="approveClassResults"
                                        @disabled($isApproved)
                                        style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.65rem 1.25rem; border-radius: 0.625rem; background: {{ $isApproved ? '#94a3b8' : '#10b981' }}; color: white; font-size: 0.875rem; font-weight: 800; cursor: {{ $isApproved ? 'not-allowed' : 'pointer' }}; opacity: {{ $isApproved ? '0.65' : '1' }}; border: none; transition: background 0.15s;"
                                        @if(!$isApproved) onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#10b981'" @endif>
                                    @if($isApproved)
                                        <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span>Results Released to Students</span>
                                    @else
                                        <svg wire:loading.remove wire:target="approveClassResults" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <svg wire:loading wire:target="approveClassResults" class="animate-spin" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24">
                                            <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="approveClassResults">Approve &amp; Release Results</span>
                                        <span wire:loading wire:target="approveClassResults">Releasing Results...</span>
                                    @endif
                                </button>
                                @if($isApproved)
                                    <span style="font-size: 10px; color: #047857; margin-top: 5px; font-weight: 600; text-align: center;">Revert approval above to update dates or recalculate.</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ══════════════════════════════════════════════════════════════════
                 STUDENT REMARKS & ATTENDANCE SECTION
            ══════════════════════════════════════════════════════════════════ --}}
            <div class="ss-card" style="padding: 0; overflow: hidden;">
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(148,163,184,0.1); background: rgba(248,250,252,0.5); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;" class="dark:bg-slate-900/40">
                    <div>
                        <h3 style="font-size: 0.95rem; font-weight: 900;" class="dark:text-white">Student Remarks &amp; Attendance</h3>
                        <p style="font-size: 0.75rem; color: #64748b;">Class Teacher: enter days present and remarks for each student, or export/import via Excel spreadsheet.</p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        {{-- Sync Daily Attendance --}}
                        <button type="button" wire:click="syncFromAttendance" wire:loading.attr="disabled" wire:target="syncFromAttendance" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #6366f1; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#4f46e5'" onmouseout="this.style.background='#6366f1'">
                            <svg wire:loading.remove wire:target="syncFromAttendance" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <svg wire:loading wire:target="syncFromAttendance" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="syncFromAttendance">Sync Daily Attendance</span>
                            <span wire:loading wire:target="syncFromAttendance">Syncing...</span>
                        </button>

                        {{-- Export Excel Template --}}
                        <button type="button" wire:click="exportRemarksSpreadsheet" wire:loading.attr="disabled" wire:target="exportRemarksSpreadsheet" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #059669; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                            <svg wire:loading.remove wire:target="exportRemarksSpreadsheet" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <svg wire:loading wire:target="exportRemarksSpreadsheet" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="exportRemarksSpreadsheet">Export Excel (.xlsx)</span>
                            <span wire:loading wire:target="exportRemarksSpreadsheet">Exporting...</span>
                        </button>

                        {{-- Import Excel File --}}
                        <label style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #0284c7; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s; margin: 0;" onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                            <svg wire:loading.remove wire:target="uploadFile" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <svg wire:loading wire:target="uploadFile" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="uploadFile">Import Filled Excel</span>
                            <span wire:loading wire:target="uploadFile">Uploading...</span>
                            <input type="file" wire:model.live="uploadFile" accept=".xlsx,.xls" style="display: none;" />
                        </label>

                        {{-- Save Inline Remarks --}}
                        <button type="button" wire:click="saveRemarks" wire:loading.attr="disabled" wire:target="saveRemarks" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 1rem; border-radius: 0.625rem; background: #4f46e5; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#4338ca'" onmouseout="this.style.background='#4f46e5'">
                            <svg wire:loading.remove wire:target="saveRemarks" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <svg wire:loading wire:target="saveRemarks" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="saveRemarks">Save Remarks &amp; Attendance</span>
                            <span wire:loading wire:target="saveRemarks">Saving...</span>
                        </button>

                        @if($this->canApprove)
                            {{-- Batch Class Results PDF (Admin Only, max 10 per batch) --}}
                            @php
                                $totalStudents = count($students);
                                $batchSize = 10;
                            @endphp
                            @if($totalStudents <= $batchSize)
                                @php
                                    $classPdfUrl = route('admin.results.class-pdf', [
                                        'session_id'   => $session_id,
                                        'term_id'      => $term_id,
                                        'classroom_id' => $classroom_id,
                                    ]);
                                @endphp
                                <a href="{{ $classPdfUrl }}" target="_blank" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #dc2626; color: white; font-size: 0.8rem; font-weight: 800; text-decoration: none; transition: background 0.15s;" onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                                    <svg style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Print Class Results (PDF)</span>
                                </a>
                            @else
                                <div style="display: inline-flex; align-items: center; flex-wrap: wrap; gap: 0.375rem;">
                                    @for($offset = 0; $offset < $totalStudents; $offset += $batchSize)
                                        @php
                                            $start = $offset + 1;
                                            $end = min($offset + $batchSize, $totalStudents);
                                            $batchUrl = route('admin.results.class-pdf', [
                                                'session_id'   => $session_id,
                                                'term_id'      => $term_id,
                                                'classroom_id' => $classroom_id,
                                                'offset'       => $offset,
                                                'limit'        => $batchSize,
                                            ]);
                                        @endphp
                                        <a href="{{ $batchUrl }}" target="_blank" style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.45rem 0.7rem; border-radius: 0.5rem; background: #dc2626; color: white; font-size: 0.75rem; font-weight: 800; text-decoration: none; transition: background 0.15s;" onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                                            <svg style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>PDF {{ $start }}–{{ $end }}</span>
                                        </a>
                                    @endfor
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                <div wire:loading wire:target="uploadFile" style="padding: 1rem; background: #e0f2fe; color: #0369a1; text-align: center; font-size: 0.875rem; font-weight: 700;">
                    Uploading &amp; parsing spreadsheet... Please wait.
                </div>

                {{-- Filter & Sort Bar --}}
                <div style="padding: 0.875rem 1.5rem; background: #ffffff; border-bottom: 1px solid rgba(148,163,184,0.1); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.875rem;" class="dark:bg-slate-900">
                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; flex: 1;">
                        {{-- Search Input --}}
                        <div style="position: relative; min-width: 220px; max-width: 320px; flex: 1;">
                            <div style="position: absolute; inset-y: 0; left: 0; padding-left: 0.75rem; display: flex; align-items: center; pointer-events: none; color: #94a3b8;">
                                <svg style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Search student name or adm no..."
                                class="ss-input"
                                style="padding-left: 2.25rem; font-size: 0.8rem; height: 38px; width: 100%;"
                            />
                            @if(!empty($search))
                                <button
                                    type="button"
                                    wire:click="$set('search', '')"
                                    style="position: absolute; inset-y: 0; right: 0; padding-right: 0.75rem; display: flex; align-items: center; color: #94a3b8; cursor: pointer; border: none; background: transparent;"
                                    title="Clear search"
                                >
                                    <svg style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            @endif
                        </div>

                        {{-- Sort By Filter Dropdown --}}
                        <div style="display: flex; align-items: center; gap: 0.375rem;">
                            <label style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; white-space: nowrap;">Sort by:</label>
                            <select wire:model.live="sortBy" class="ss-select" style="font-size: 0.8rem; height: 38px; min-width: 200px; font-weight: 700;">
                                <option value="name">Student Name (A - Z)</option>
                                <option value="position">Position (1st - Last)</option>
                                <option value="mark_obtained">Mark Obtained (Highest - Lowest)</option>
                                <option value="percentage">Percentage Overall (Highest - Lowest)</option>
                                <option value="admission_number">Admission Number</option>
                            </select>
                        </div>

                        {{-- Sort Direction Toggle Button --}}
                        <button
                            type="button"
                            wire:click="toggleSortDirection"
                            style="display: inline-flex; align-items: center; gap: 0.375rem; height: 38px; padding: 0 0.85rem; border-radius: 0.5rem; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.15s;"
                            title="Toggle sort direction: {{ $sortDirection === 'asc' ? 'Ascending' : 'Descending' }}"
                            class="dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200"
                        >
                            @if($sortDirection === 'asc')
                                <svg style="width: 15px; height: 15px; color: #4f46e5;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                                </svg>
                                <span>Ascending (▲)</span>
                            @else
                                <svg style="width: 15px; height: 15px; color: #4f46e5;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4"/>
                                </svg>
                                <span>Descending (▼)</span>
                            @endif
                        </button>
                    </div>

                    {{-- Students Count Pill --}}
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 9999px; background: #f1f5f9; color: #475569; display: inline-flex; align-items: center; gap: 0.35rem;" class="dark:bg-slate-800 dark:text-slate-300">
                            <svg style="width: 14px; height: 14px; color: #6366f1;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span>{{ count($students) }} {{ \Illuminate\Support\Str::plural('Student', count($students)) }}</span>
                        </span>
                    </div>
                </div>

                @php
                    $principalTitle = \App\Models\Setting::where('key', 'rc_principal_title')->value('value') ?: 'Head Teacher';
                @endphp

                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="text-align: left; border-bottom: 1px solid rgba(148,163,184,0.1); font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 800; background: rgba(248,250,252,0.6);" class="dark:bg-slate-800/40">
                                <th style="padding: 0.875rem 0.75rem; width: 45px; text-align: center;">S/N</th>
                                <th style="padding: 0.875rem 0.85rem; width: 125px; cursor: pointer; user-select: none;" wire:click="setSort('admission_number')" title="Click to sort by Admission Number">
                                    <div style="display: flex; align-items: center; gap: 0.25rem;">
                                        <span>Adm No</span>
                                        @if($sortBy === 'admission_number')
                                            <span style="color: #4f46e5; font-size: 10px;">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th style="padding: 0.875rem 0.85rem; min-width: 190px; cursor: pointer; user-select: none;" wire:click="setSort('name')" title="Click to sort by Student Name">
                                    <div style="display: flex; align-items: center; gap: 0.25rem;">
                                        <span>Student Name</span>
                                        @if($sortBy === 'name')
                                            <span style="color: #4f46e5; font-size: 10px;">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th style="padding: 0.875rem 0.85rem; width: 110px;">Division</th>
                                <th style="padding: 0.875rem 0.85rem; text-align: center; width: 115px; cursor: pointer; user-select: none;" wire:click="setSort('mark_obtained')" title="Click to sort by Mark Obtained">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.25rem;">
                                        <span>Mark Obtained</span>
                                        @if($sortBy === 'mark_obtained')
                                            <span style="color: #4f46e5; font-size: 10px;">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th style="padding: 0.875rem 0.85rem; text-align: center; width: 125px; cursor: pointer; user-select: none;" wire:click="setSort('percentage')" title="Click to sort by Percentage Overall">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.25rem;">
                                        <span>Percentage Overall</span>
                                        @if($sortBy === 'percentage')
                                            <span style="color: #4f46e5; font-size: 10px;">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th style="padding: 0.875rem 0.85rem; text-align: center; width: 95px; cursor: pointer; user-select: none;" wire:click="setSort('position')" title="Click to sort by Position">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.25rem;">
                                        <span>Position</span>
                                        @if($sortBy === 'position')
                                            <span style="color: #4f46e5; font-size: 10px;">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th style="padding: 0.875rem 0.85rem; width: 105px; text-align: center;">Times Present</th>
                                <th style="padding: 0.875rem 0.85rem; min-width: 220px;">Class Teacher's Comment</th>
                                <th style="padding: 0.875rem 0.85rem; min-width: 220px;">{{ $principalTitle }}'s Comment</th>
                                @if($this->canApprove)
                                    <th style="padding: 0.875rem 0.85rem; text-align: center; width: 55px;">Print</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $idx => $st)
                                <tr wire:key="student-row-{{ $st['student_id'] }}" style="border-bottom: 1px solid rgba(148,163,184,0.05);" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                    <td style="padding: 0.875rem 0.75rem; color: #64748b; text-align: center; font-weight: 700;">{{ $idx + 1 }}</td>
                                    <td style="padding: 0.875rem 0.85rem; font-weight: 700; color: #475569; font-family: monospace;">{{ $st['admission_number'] }}</td>
                                    <td style="padding: 0.875rem 0.85rem; font-weight: 800;" class="dark:text-white">{{ $st['full_name'] }}</td>
                                    <td style="padding: 0.875rem 0.85rem;">
                                        @if($st['department'])
                                            <span style="display: inline-flex; padding: 0.2rem 0.5rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 700; background: #e0e7ff; color: #3730a3;">
                                                Dept: {{ $st['department'] }}
                                            </span>
                                        @elseif($st['arm'])
                                            <span style="display: inline-flex; padding: 0.2rem 0.5rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 700; background: #fef3c7; color: #92400e;">
                                                Arm: {{ $st['arm'] }}
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                    {{-- Mark Obtained --}}
                                    <td style="padding: 0.875rem 0.85rem; text-align: center; font-weight: 800;">
                                        @if($st['grand_total'] !== null)
                                            <div style="display: inline-flex; flex-direction: column; align-items: center;">
                                                <span style="display: inline-flex; align-items: center; justify-content: center; padding: 0.2rem 0.55rem; border-radius: 0.375rem; background: #f1f5f9; color: #0f172a; font-weight: 900; font-size: 0.85rem;" class="dark:bg-slate-800 dark:text-slate-100">
                                                    {{ is_numeric($st['grand_total']) ? (float) $st['grand_total'] : $st['grand_total'] }}
                                                </span>
                                                @if(!empty($st['subjects_count']))
                                                    <span style="font-size: 0.65rem; color: #94a3b8; font-weight: 600; margin-top: 2px;">
                                                        {{ $st['subjects_count'] }} {{ \Illuminate\Support\Str::plural('subj', $st['subjects_count']) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                    {{-- Percentage Overall --}}
                                    <td style="padding: 0.875rem 0.85rem; text-align: center; font-weight: 800;">
                                        @if($st['average'] !== null)
                                            <span style="display: inline-flex; align-items: center; justify-content: center; padding: 0.2rem 0.55rem; border-radius: 0.375rem; background: #eef2ff; color: #4338ca; font-weight: 900; font-size: 0.85rem;" class="dark:bg-indigo-950/60 dark:text-indigo-300">
                                                {{ is_numeric($st['average']) ? round((float) $st['average'], 1) . '%' : $st['average'] . '%' }}
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                    {{-- Position --}}
                                    <td style="padding: 0.875rem 0.85rem; text-align: center; font-weight: 800;">
                                        @if(!empty($st['department_position']))
                                            <div style="font-size:0.85rem;font-weight:800;color:#1e293b;" class="dark:text-white">
                                                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.45rem; border-radius: 0.25rem; background: #ecfdf5; color: #065f46; font-weight: 900;">
                                                    {{ $this->formatOrdinal($st['department_position']) }}
                                                </span>
                                                <span style="font-size:0.7rem;color:#64748b;font-weight:normal;">/{{ $st['department_population'] }}</span>
                                            </div>
                                            <div style="font-size:0.65rem;color:#94a3b8;font-weight:600;">Set: {{ $this->formatOrdinal($st['position']) }}/{{ $st['class_population'] }}</div>
                                        @elseif(!empty($st['arm_position']))
                                            <div style="font-size:0.85rem;font-weight:800;color:#1e293b;" class="dark:text-white">
                                                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.45rem; border-radius: 0.25rem; background: #fef3c7; color: #92400e; font-weight: 900;">
                                                    {{ $this->formatOrdinal($st['arm_position']) }}
                                                </span>
                                                <span style="font-size:0.7rem;color:#64748b;font-weight:normal;">/{{ $st['arm_population'] }}</span>
                                            </div>
                                            <div style="font-size:0.65rem;color:#94a3b8;font-weight:600;">Set: {{ $this->formatOrdinal($st['position']) }}/{{ $st['class_population'] }}</div>
                                        @elseif(!empty($st['position']))
                                            <span style="display: inline-flex; align-items: center; padding: 0.2rem 0.55rem; border-radius: 0.375rem; background: #e0f2fe; color: #0369a1; font-weight: 900; font-size: 0.85rem;">
                                                {{ $this->formatOrdinal($st['position']) }}
                                            </span>
                                            @if(!empty($st['class_population']))
                                                <span style="font-size:0.7rem;color:#64748b;font-weight:normal; margin-left: 2px;">/{{ $st['class_population'] }}</span>
                                            @endif
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                    {{-- Times Present --}}
                                    <td style="padding: 0.5rem 0.85rem;">
                                        <input type="number" wire:model.blur="remarks.{{ $st['student_id'] }}.times_present" placeholder="Days" min="0" class="ss-input" style="padding: 0.375rem 0.5rem; font-size: 0.8rem; text-align: center; width: 100%; min-width: 60px;" />
                                    </td>
                                    {{-- Class Teacher's Comment --}}
                                    <td style="padding: 0.5rem 0.85rem;">
                                        <input type="text" wire:model.blur="remarks.{{ $st['student_id'] }}.class_teacher_comment" placeholder="Enter remark (e.g. An attentive and hardworking student)" class="ss-input" style="padding: 0.375rem 0.5rem; font-size: 0.8rem; width: 100%;" />
                                    </td>
                                    {{-- Head Teacher's Comment --}}
                                    <td style="padding: 0.5rem 0.85rem;">
                                        @if($this->canApprove)
                                            <input type="text" wire:model.blur="remarks.{{ $st['student_id'] }}.principal_comment" placeholder="{{ $principalTitle }} remark (auto-assigned by grade, editable)" class="ss-input" style="padding: 0.375rem 0.5rem; font-size: 0.8rem; width: 100%;" />
                                        @else
                                            <span style="font-size: 0.8rem; color: #475569; font-style: italic;">
                                                {{ $st['principal_comment'] ?? 'Auto-assigned by grade' }}
                                            </span>
                                        @endif
                                    </td>
                                    @if($this->canApprove)
                                        <td style="padding: 0.5rem 0.85rem; text-align: center;">
                                            <a href="{{ route('admin.results.student-pdf', ['session_id' => $session_id, 'term_id' => $term_id, 'student_id' => $st['student_id']]) }}" target="_blank" title="Print Student Report Card" style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 0.375rem; background: #fee2e2; color: #dc2626; text-decoration: none; transition: background 0.15s;" onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fee2e2'">
                                                <svg style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $this->canApprove ? 11 : 10 }}" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                        @if(!empty($search))
                                            No students match "{{ $search }}". <button type="button" wire:click="$set('search', '')" style="color: #4f46e5; font-weight: 700; text-decoration: underline; background: none; border: none; cursor: pointer;">Clear search</button>
                                        @else
                                            No enrolled students found in this classroom for the selected session.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════════
                 BEHAVIORAL TRAITS & PSYCHOMOTOR SKILLS SECTION
            ══════════════════════════════════════════════════════════════════ --}}
            <div class="ss-card" style="padding: 0; overflow: hidden;">
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(148,163,184,0.1); background: rgba(248,250,252,0.5); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;" class="dark:bg-slate-900/40">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <h3 style="font-size: 0.95rem; font-weight: 900;" class="dark:text-white">Affective Domain &amp; Psychomotor Skills Rating</h3>
                            <span style="font-size: 0.7rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: #e0e7ff; color: #4338ca;">1 – 5 Scale</span>
                        </div>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem;">Class Teacher: rate character traits (6 affective) and practical skills (6 psychomotor), or export/import via Excel spreadsheet.</p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        {{-- Pre-fill All with 5 --}}
                        <button type="button" wire:click="prefillAllTraits(5)" wire:loading.attr="disabled" wire:target="prefillAllTraits" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #f59e0b; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#d97706'" onmouseout="this.style.background='#f59e0b'">
                            <svg wire:loading.remove wire:target="prefillAllTraits" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <svg wire:loading wire:target="prefillAllTraits" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="prefillAllTraits">Pre-fill All with 5</span>
                            <span wire:loading wire:target="prefillAllTraits">Pre-filling...</span>
                        </button>

                        {{-- Export Traits Excel Template --}}
                        <button type="button" wire:click="exportTraitsSpreadsheet" wire:loading.attr="disabled" wire:target="exportTraitsSpreadsheet" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #059669; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                            <svg wire:loading.remove wire:target="exportTraitsSpreadsheet" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <svg wire:loading wire:target="exportTraitsSpreadsheet" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="exportTraitsSpreadsheet">Export Traits (.xlsx)</span>
                            <span wire:loading wire:target="exportTraitsSpreadsheet">Exporting...</span>
                        </button>

                        {{-- Import Traits Excel File --}}
                        <label style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; background: #0284c7; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s; margin: 0;" onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                            <svg wire:loading.remove wire:target="traitsFile" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <svg wire:loading wire:target="traitsFile" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="traitsFile">Import Filled Traits</span>
                            <span wire:loading wire:target="traitsFile">Uploading...</span>
                            <input type="file" wire:model.live="traitsFile" accept=".xlsx,.xls" style="display: none;" />
                        </label>

                        {{-- Save Traits --}}
                        <button type="button" wire:click="saveTraits" wire:loading.attr="disabled" wire:target="saveTraits" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.5rem 1rem; border-radius: 0.625rem; background: #4f46e5; color: white; font-size: 0.8rem; font-weight: 800; cursor: pointer; border: none; transition: background 0.15s;" onmouseover="this.style.background='#4338ca'" onmouseout="this.style.background='#4f46e5'">
                            <svg wire:loading.remove wire:target="saveTraits" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <svg wire:loading wire:target="saveTraits" class="animate-spin" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="saveTraits">Save Traits &amp; Skills</span>
                            <span wire:loading wire:target="saveTraits">Saving...</span>
                        </button>
                    </div>
                </div>

                <div wire:loading wire:target="traitsFile" style="padding: 1rem; background: #ecfdf5; color: #065f46; text-align: center; font-size: 0.875rem; font-weight: 700;">
                    Uploading &amp; parsing traits spreadsheet... Please wait.
                </div>

                <div style="overflow-x: auto;">
                    @php
                        $affTraits = \App\Services\ClassTraitsSpreadsheetService::getAffectiveTraits();
                        $psySkills = \App\Services\ClassTraitsSpreadsheetService::getPsychomotorSkills();
                        $affCount = count($affTraits);
                        $psyCount = count($psySkills);
                        $totalCols = 3 + $affCount + $psyCount;
                    @endphp
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.15); font-size: 11px; text-transform: uppercase; font-weight: 800;">
                                <th rowspan="2" style="padding: 0.625rem 0.75rem; width: 45px; text-align: center; vertical-align: middle; color: #94a3b8; border-right: 1px solid rgba(148,163,184,0.1);">S/N</th>
                                <th rowspan="2" style="padding: 0.625rem 0.75rem; width: 110px; vertical-align: middle; color: #94a3b8; border-right: 1px solid rgba(148,163,184,0.1);">Adm No</th>
                                <th rowspan="2" style="padding: 0.625rem 0.75rem; min-width: 170px; vertical-align: middle; color: #94a3b8; border-right: 1px solid rgba(148,163,184,0.1);">Student Name</th>
                                @if($affCount > 0)
                                    <th colspan="{{ $affCount }}" style="padding: 0.5rem 0.75rem; text-align: center; background: #eff6ff; color: #1e40af; border-right: 2px solid #93c5fd;" class="dark:bg-blue-950/60 dark:text-blue-300">
                                        Affective Domain (Character &amp; Conduct)
                                    </th>
                                @endif
                                @if($psyCount > 0)
                                    <th colspan="{{ $psyCount }}" style="padding: 0.5rem 0.75rem; text-align: center; background: #ecfdf5; color: #065f46;" class="dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Psychomotor Skills &amp; Activities
                                    </th>
                                @endif
                            </tr>
                            <tr style="border-bottom: 2px solid rgba(148,163,184,0.2); font-size: 10px; font-weight: 800; text-transform: uppercase;">
                                {{-- Affective --}}
                                @foreach($affTraits as $k => $label)
                                    <th title="{{ $label }}" style="padding: 0.35rem 0.2rem; width: 52px; text-align: center; background: #f0f7ff; color: #1e40af; {{ $loop->last ? 'border-right: 2px solid #93c5fd;' : '' }}" class="dark:bg-blue-950/40 dark:text-blue-200">
                                        {{ \Illuminate\Support\Str::limit($label, 8, '.') }}
                                    </th>
                                @endforeach

                                {{-- Psychomotor --}}
                                @foreach($psySkills as $k => $label)
                                    <th title="{{ $label }}" style="padding: 0.35rem 0.2rem; width: 52px; text-align: center; background: #f0fdf4; color: #065f46;" class="dark:bg-emerald-950/40 dark:text-emerald-200">
                                        {{ \Illuminate\Support\Str::limit($label, 8, '.') }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $idx => $st)
                                @php $sid = $st['student_id']; @endphp
                                <tr style="border-bottom: 1px solid rgba(148,163,184,0.06);">
                                    <td style="padding: 0.5rem 0.75rem; text-align: center; color: #64748b; border-right: 1px solid rgba(148,163,184,0.08);">{{ $idx + 1 }}</td>
                                    <td style="padding: 0.5rem 0.75rem; font-weight: 700; color: #475569; border-right: 1px solid rgba(148,163,184,0.08);">{{ $st['admission_number'] }}</td>
                                    <td style="padding: 0.5rem 0.75rem; font-weight: 800; border-right: 1px solid rgba(148,163,184,0.08);" class="dark:text-white">{{ $st['full_name'] }}</td>

                                    {{-- Affective --}}
                                    @foreach($affTraits as $k => $label)
                                        <td style="padding: 0.35rem 0.25rem; text-align: center; background: rgba(239,246,255,0.25); {{ $loop->last ? 'border-right: 2px solid #93c5fd;' : '' }}">
                                            <input type="number" min="1" max="5" step="1" wire:model.blur="traits.{{ $sid }}.affective.{{ $k }}" placeholder="—" class="ss-input" style="padding: 0.25rem 0.15rem; font-size: 0.8rem; text-align: center; width: 100%; min-width: 38px; font-weight: 800;" />
                                        </td>
                                    @endforeach

                                    {{-- Psychomotor --}}
                                    @foreach($psySkills as $k => $label)
                                        <td style="padding: 0.35rem 0.25rem; text-align: center; background: rgba(236,253,245,0.25);">
                                            <input type="number" min="1" max="5" step="1" wire:model.blur="traits.{{ $sid }}.psychomotor.{{ $k }}" placeholder="—" class="ss-input" style="padding: 0.25rem 0.15rem; font-size: 0.8rem; text-align: center; width: 100%; min-width: 38px; font-weight: 800;" />
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $totalCols }}" style="padding: 2rem; text-align: center; color: #94a3b8;">
                                        No enrolled students found in this classroom for the selected session.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Scale legend footer --}}
                <div style="padding: 0.75rem 1.5rem; background: rgba(248,250,252,0.6); border-top: 1px solid rgba(148,163,184,0.1); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; font-size: 0.75rem; color: #64748b;" class="dark:bg-slate-900/40">
                    <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                        <span style="font-weight: 800; color: #334155;" class="dark:text-slate-300">Rating Scale:</span>
                        <span><strong style="color: #059669;">5</strong> = Excellent</span>
                        <span><strong style="color: #2563eb;">4</strong> = Very Good</span>
                        <span><strong style="color: #d97706;">3</strong> = Good</span>
                        <span><strong style="color: #ea580c;">2</strong> = Fair</span>
                        <span><strong style="color: #dc2626;">1</strong> = Poor</span>
                    </div>
                    <div style="font-size: 0.7rem; color: #94a3b8;">
                        * Leave blank to use system standard defaults on report cards.
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════════
                 SUBJECT CHECKLIST TABLE
            ══════════════════════════════════════════════════════════════════ --}}
            <div class="ss-card" style="padding: 0; overflow: hidden;">
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(148,163,184,0.1); background: rgba(248,250,252,0.5);" class="dark:bg-slate-900/40">
                    <h3 style="font-size: 0.875rem; font-weight: 900;" class="dark:text-white">Class Subjects Checklist</h3>
                </div>

                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid rgba(148,163,184,0.1); font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 800;">
                            <th style="padding: 0.875rem 1.5rem;">Subject Name</th>
                            <th style="padding: 0.875rem 1.5rem;">Code</th>
                            <th style="padding: 0.875rem 1.5rem; text-align: center;">Status</th>
                            <th style="padding: 0.875rem 1.5rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subjects as $subj)
                            <tr style="border-bottom: 1px solid rgba(148,163,184,0.05);">
                                <td style="padding: 1rem 1.5rem; font-weight: 700;" class="dark:text-white">
                                    {{ $subj['name'] }}
                                </td>
                                <td style="padding: 1rem 1.5rem; color: #64748b;">
                                    {{ $subj['code'] ?: '—' }}
                                </td>
                                <td style="padding: 1rem 1.5rem; text-align: center;">
                                    @if($subj['is_published'])
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 800; background: #d1fae5; color: #065f46;">
                                            ✓ Published
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 800; background: #fef3c7; color: #92400e;">
                                            ● Pending Subject Teacher
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 1rem 1.5rem; text-align: right;">
                                    @php
                                        $panelId = filament()->getCurrentPanel()?->getId() ?? 'teacher';
                                        $enterScoresRoute = "filament.{$panelId}.pages.enter-scores";
                                        $scoresUrl = \Illuminate\Support\Facades\Route::has($enterScoresRoute)
                                            ? route($enterScoresRoute, [
                                                'session_id' => $session_id,
                                                'term_id' => $term_id,
                                                'classroom_id' => $classroom_id,
                                                'subject_id' => $subj['id'],
                                            ])
                                            : null;
                                    @endphp
                                    @if($scoresUrl)
                                        <a href="{{ $scoresUrl }}" style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.35rem 0.75rem; border-radius: 0.5rem; font-size: 0.75rem; font-weight: 700; background: rgba(99,102,241,0.1); color: #4f46e5; text-decoration: none;" onmouseover="this.style.background='rgba(99,102,241,0.2)'" onmouseout="this.style.background='rgba(99,102,241,0.1)'">
                                            <svg style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>View Scores</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 2rem; text-align: center; color: #94a3b8;">
                                    No subjects assigned to this classroom.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="ss-card" style="text-align: center; padding: 3rem 1.5rem;">
                <p style="color: #94a3b8; font-weight: 700;">Please select an Academic Session, Term, and Classroom to review subject status, manage remarks, and approve results.</p>
            </div>
        @endif

        {{-- Missing Mid-Term Details Modal --}}
        <div
            x-data="{ copied: false }"
            x-on:open-missing-midterm-modal.window="$wire.set('showMissingMidtermModal', true)"
        >
            @if($showMissingMidtermModal && !empty($missingMidtermDetails))
                <div style="position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background: rgba(15, 23, 42, 0.65); padding: 1rem;">
                    <div style="background: #ffffff; color: #0f172a; border-radius: 1rem; max-width: 680px; width: 100%; max-height: 85vh; display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden;" class="dark:bg-slate-900 dark:text-slate-100">
                        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(148,163,184,0.2); display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <h3 style="font-size: 1.1rem; font-weight: 800; color: #dc2626; margin: 0;">
                                    Missing Mid-Term Scores — {{ $missingMidtermClassName }}
                                </h3>
                                <p style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">
                                    Enter mid-term scores (or mark Absent) for these students, lock mid-term, then recalculate.
                                </p>
                            </div>
                            <button type="button" wire:click="$set('showMissingMidtermModal', false)" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #64748b; padding: 0.25rem 0.5rem;">✕</button>
                        </div>

                        <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1;">
                            @foreach($missingMidtermDetails as $subjectName => $items)
                                <div style="margin-bottom: 1.25rem;">
                                    <div style="font-size: 0.85rem; font-weight: 800; color: #1e293b; margin-bottom: 0.5rem;" class="dark:text-slate-200">
                                        {{ $subjectName }} ({{ count($items) }})
                                    </div>
                                    <ol style="margin: 0; padding-left: 1.25rem; font-size: 0.85rem; line-height: 1.6;">
                                        @foreach($items as $item)
                                            <li>
                                                <span style="font-weight: 700;">{{ $item['name'] }}</span>
                                                <span style="color: #dc2626; font-size: 0.8rem;">({{ $item['reason'] }})</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endforeach
                        </div>

                        <div style="padding: 1rem 1.5rem; border-top: 1px solid rgba(148,163,184,0.2); display: flex; justify-content: flex-end; gap: 0.75rem;">
                            @php
                                $waLines = ["*{$missingMidtermClassName} - MISSING MID-TERM SCORES*"];
                                foreach ($missingMidtermDetails as $sName => $items) {
                                    $waLines[] = "\n*{$sName} (" . count($items) . "):*";
                                    foreach ($items as $idx => $item) {
                                        $waLines[] = ($idx + 1) . ". {$item['name']} ({$item['reason']})";
                                    }
                                }
                                $waText = implode("\n", $waLines);
                            @endphp
                            <button
                                type="button"
                                x-on:click="navigator.clipboard.writeText(@js($waText)); copied = true; setTimeout(() => copied = false, 2000);"
                                style="padding: 0.5rem 1rem; border-radius: 0.5rem; background: #16a34a; color: white; font-size: 0.8rem; font-weight: 700; border: none; cursor: pointer;"
                            >
                                <span x-show="!copied">Copy for WhatsApp</span>
                                <span x-show="copied">Copied!</span>
                            </button>
                            <button
                                type="button"
                                wire:click="$set('showMissingMidtermModal', false)"
                                style="padding: 0.5rem 1rem; border-radius: 0.5rem; background: #e2e8f0; color: #1e293b; font-size: 0.8rem; font-weight: 700; border: none; cursor: pointer;"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
