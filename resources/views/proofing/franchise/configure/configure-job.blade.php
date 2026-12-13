@extends('proofing.layouts.master')
@section('title', 'Configure Job')

@section('css')
    <link href="{{ URL::asset('proofing-assets/vendors/css/flatpickr.min.css')}}" rel="stylesheet" />
    <link href="{{ URL::asset('proofing-assets/vendors/bootstrap-multiselect-0.9.15/dist/css/bootstrap-multiselect.css')}}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('proofing-assets/custom/validate.css') }}">

    <style>
        /* Keep checkboxes on the same line in every column (the Sort Order text under one of them must not shift it). */
        .fixed-table tbody td { vertical-align: top; }
        .fixed-table tbody td:first-child > div { margin-top: .5rem !important; }

        .table-fixed-header {
            position: relative;
            overflow-y: auto;
            max-height: 1000px; /* Adjust the height as needed */
        }
        
        /* Sticky header cells */
        .table-fixed-header thead th {
            position: sticky;
            top: 0;
            background: #fff;
            z-index: 10;

            /* ✅ SINGLE border that stays visible */
            border-top: 1px solid #dee2e6 !important;
        }

        /* REMOVE extra borders and shadows */
        .table-fixed-header thead {
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: none;
            border-bottom: none;
        }

        /* If you still want separation line under header, use this instead */
        .table-fixed-header thead tr {
            box-shadow: 0 2px 0 #dee2e6;
        }

        .table-fixed-header thead tr:nth-child(2) th {
            top: 45px;
        }

        .progress {
            height: 22px;
        }
        
        .progress-bar {
            background-color: #88c671;
        }

        .group-image-dropzone {
            border-radius: 4px;
            transition: background-color 0.15s ease, outline-color 0.15s ease;
        }

        .group-image-dropzone.is-dragover {
            background-color: rgba(0, 123, 255, 0.08);
            outline: 2px dashed #007bff;
            outline-offset: 2px;
        }

        .group-image-dropzone.is-dragover .modal-thumb {
            opacity: 0.7;
        }

        /* Style the input field if you want to display it when users select a file */
        input[type="file"]:focus + .custom-file-label {
            outline: none;
            box-shadow: 0 0 5px #007bff;
        }
        .flatpickr-input {
            background-color: white !important;
        }
        /* Fix upload button overflowing column */
        td .custom-file-label.btn {
            display: inline-block;
            width: 100%;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            position: relative;
        }

        /* Prevent Bootstrap pseudo-elements from breaking layout */
        .custom-file-label::after {
            display: none !important;
        }

        /*table folder config adjustments*/
        .fixed-table {
            table-layout: auto;
            width: 100%;
            min-width: 1700px;
        }
        .fixed-table th:first-child,
        .fixed-table td:first-child {
            min-width: 180px;
            white-space: nowrap;
        }
        .fixed-table th:not(:first-child),
        .fixed-table td:not(:first-child) {
            min-width: 110px;
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }
        .fixed-table .group-image-col {
            min-width: 140px;
        }
        /* Header rules are drawn as inset shadows (not borders) so they stay visible while the sticky header scrolls */
        .fixed-table thead th { border-top: 0 !important; }
        .fixed-table thead tr:first-child th { box-shadow: inset 0 1px 0 #d4d4d4; }
        .fixed-table thead tr:first-child th.col-group-head { border-bottom: 0 !important; box-shadow: inset 0 1px 0 #d4d4d4, inset 0 -1px 0 #d4d4d4; }
        .fixed-table thead tr:first-child th.col-divider-right { box-shadow: inset 0 1px 0 #d4d4d4, inset -1px 0 0 #d4d4d4; }
        .fixed-table thead tr:first-child th.col-group-head.col-divider-left { box-shadow: inset 0 1px 0 #d4d4d4, inset 0 -1px 0 #d4d4d4, inset 1px 0 0 #d4d4d4; }
        .fixed-table thead tr:nth-child(2) th.col-divider-left { box-shadow: inset 1px 0 0 #d4d4d4; }
        .fixed-table td .btn {
            white-space: nowrap;
        }
        /*table folder config adjustments*/

    </style> 
@stop

@section('content')

    @php
        use Illuminate\Support\Facades\Crypt;
        use Illuminate\Support\Facades\URL;
        use Carbon\Carbon;
        use App\Helpers\Helper;
    @endphp

@if(isset($selectedJob))
    @php
        $notificationsMatrix = $selectedJob->notifications_matrix;
        $notificationsMatrix = $notificationsMatrix ? json_decode($notificationsMatrix, true) : [];
    @endphp

    {{-- @if(Auth::user()->hasRole(['superadmin', 'admin', 'franchise'])) --}}
        @php

            $defaultDate = Carbon::now()->format('d/m/Y g:i A');
            $jobKeyHash = Crypt::encryptString($selectedJob->ts_jobkey);
            $jobIdHash = Crypt::encryptString($selectedJob->ts_job_id);

            if ($selectedJob->proof_start) {
                $review_due_start = Carbon::parse($selectedJob->proof_start)->format('d/m/Y g:i A');
                $trigger_review_due_start = false;
            } else {
                $review_due_start = $defaultDate;
                $trigger_review_due_start = true;
            }

            if ($selectedJob->proof_warning) {
                $review_due_warning = Carbon::parse($selectedJob->proof_warning)->format('d/m/Y g:i A');
                $trigger_review_due_warning = false;
            } else {
                $review_due_warning = $defaultDate;
                $trigger_review_due_warning = true;
            }

            if ($selectedJob->proof_due) {
                $review_due = Carbon::parse($selectedJob->proof_due)->format('d/m/Y g:i A');
                $trigger_review_due = false;
            } else {
                $review_due = $defaultDate;
                $trigger_review_due = true;
            }

            if ($selectedJob->proof_catchup) {
                $review_due_catchup = Carbon::parse($selectedJob->proof_catchup)->format('d/m/Y g:i A');
                $trigger_review_due_catchup = false;
            } else {
                $review_due_catchup = null;
                $trigger_review_due_catchup = false;
            }

            $isVisibleForProofingList = [];
            $isVisibleForProofingCounter = ['true' => 0, 'false' => 0];

            $isEditPortraitsList = [];
            $isEditPortraitsCounter = ['true' => 0, 'false' => 0];

            $isEditGroupList = [];
            $isEditGroupCounter = ['true' => 0, 'false' => 0];

            $isSubjectListAllowedList = [];
            $isSubjectListAllowedCounter = ['true' => 0, 'false' => 0];

            $isEditPrincipalList = [];
            $isEditPrincipalCounter = ['true' => 0, 'false' => 0];

            $isEditDeputyList = [];
            $isEditDeputyCounter = ['true' => 0, 'false' => 0];

            $isEditTeacherList = [];
            $isEditTeacherCounter = ['true' => 0, 'false' => 0];

            $isEditSalutationList = [];
            $isEditSalutationCounter = ['true' => 0, 'false' => 0];

            $isEditJobTitleList = [];
            $isEditJobTitleCounter = ['true' => 0, 'false' => 0];

            $isEditJobShowSalutationPortraitList = [];
            $isEditJobShowSalutationPortraitCounter = ['true' => 0, 'false' => 0];

            $isEditJobPrefixSuffixPortraitList = [];
            $isEditJobPrefixSuffixPortraitCounter = ['true' => 0, 'false' => 0];

            $isEditJobShowSalutationGroup = [];
            $isEditJobShowSalutationGroupCounter = ['true' => 0, 'false' => 0];

            $isEditJobPrefixSuffixGroupList = [];
            $isEditJobPrefixSuffixGroupCounter = ['true' => 0, 'false' => 0];  

            // Iterate over folder details and update lists and counters
            foreach ($selectedFolders as $folderDetail) {
                $hasSortOrder = (bool) ($folderDetail->has_subject_sort_order || $folderDetail->has_attached_sort_order);

                $SortOrderList[$folderDetail->ts_folder_id] = $hasSortOrder
                    ? 'TNJ Sort Order' : 'Alphabetical';

                $isVisibleForProofingList[$folderDetail->ts_folder_id] = $folderDetail->is_visible_for_proofing;
                $isVisibleForProofingCounter[$folderDetail->is_visible_for_proofing ? 'true' : 'false']++;

                $isEditPortraitsList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_portraits;
                $isEditPortraitsCounter[$folderDetail->is_edit_portraits ? 'true' : 'false']++;

                $isEditGroupList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_groups;
                $isEditGroupCounter[$folderDetail->is_edit_groups ? 'true' : 'false']++;

                $isEditJobTitleList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_job_title;
                $isEditJobTitleCounter[$folderDetail->is_edit_job_title ? 'true' : 'false']++;

                $isEditJobShowSalutationPortraitList[$folderDetail->ts_folder_id] = $folderDetail->show_salutation_portraits;
                $isEditJobShowSalutationPortraitCounter[$folderDetail->show_salutation_portraits ? 'true' : 'false']++;

                $isEditJobPrefixSuffixPortraitList[$folderDetail->ts_folder_id] = $folderDetail->show_prefix_suffix_portraits;
                $isEditJobPrefixSuffixPortraitCounter[$folderDetail->show_prefix_suffix_portraits ? 'true' : 'false']++;

                $isEditJobShowSalutationGroupList[$folderDetail->ts_folder_id] = $folderDetail->show_salutation_groups;
                $isEditJobShowSalutationGroupCounter[$folderDetail->show_salutation_groups ? 'true' : 'false']++;

                $isEditJobPrefixSuffixGroupList[$folderDetail->ts_folder_id] = $folderDetail->show_prefix_suffix_groups;
                $isEditJobPrefixSuffixGroupCounter[$folderDetail->show_prefix_suffix_groups ? 'true' : 'false']++;

                // $isEditSalutationList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_salutation;
                // $isEditSalutationCounter[$folderDetail->is_edit_salutation ? 'true' : 'false']++;

                $isSubjectListAllowedList[$folderDetail->ts_folder_id] = $folderDetail->is_subject_list_allowed;
                $isSubjectListAllowedCounter[$folderDetail->is_subject_list_allowed ? 'true' : 'false']++;

                $isEditPrincipalList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_principal;
                $isEditPrincipalCounter[$folderDetail->is_edit_principal ? 'true' : 'false']++;

                $isEditDeputyList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_deputy;
                $isEditDeputyCounter[$folderDetail->is_edit_deputy ? 'true' : 'false']++;

                $isEditTeacherList[$folderDetail->ts_folder_id] = $folderDetail->is_edit_teacher;
                $isEditTeacherCounter[$folderDetail->is_edit_teacher ? 'true' : 'false']++;
            }

            // $artifactListingByTokenAndUrl = [];
            // foreach ($artifacts as $artifact) {
            //     $artifactListingByTokenAndUrl[$artifact->token] = $artifact->full_url;
            // }

            $imageOptions = [
                'class' => "mx-auto d-block",
                'style' => "max-width: 100%;",
            ];
        @endphp
<!-- 
        <div class="row">
            <div class="col-lg-12">
                <h1 class="page-header">
                    {{ __(':name Configuration', ['name' => $selectedJob->ts_jobname]) }}
                </h1>
            </div>
        </div> -->

        <div class="py-4 flex items-center justify-between">
            <h3 class="text-2xl">{{ __(':name Configuration', ['name' => $selectedJob->ts_jobname]) }}</h3>
        </div>

        <div class="row mb-3">
            <div class="col-12 m-auto">
                @php
                    $doneUrl = route('proofing');
                    if (session('openJob') === true && isset($selectedJob)) {
                        $doneUrl = URL::signedRoute('proofing.dashboard', ['hash' => Crypt::encryptString($selectedJob->ts_jobkey)]);
                    }
                @endphp
                <a href="{{ $doneUrl }}" class="btn btn-primary float-right pl-4 pr-4">{{ __('Done') }}</a>
            </div>
        </div>

        <div class="row">
            <div class="col-12 m-auto">
                <div class="card proofing-box">
                    <div class="card-header">
                        <legend>{{ __('School Configuration') }}</legend>
                    </div>
                    <div class="card-body">
                            <input type='hidden' value='{{$hash}}' name='jobHash'>
                        {{-- Proofing Timeline --}}
                            @include('proofing.franchise.configure.proofing-timeline')
                        {{-- Proofing Timeline --}}
                        <hr>
                        {{-- Email Notifiction --}}
                            @include('proofing.franchise.configure.email-notifications')
                        {{-- Email Notifiction --}}
                        <hr>
                        {{-- TNJ Data Refresh --}}
                            @include('proofing.franchise.configure.tnj-refresh',['jobKeyHash' => $jobKeyHash])
                        {{-- TNJ Data Refresh --}}
                    </div>
                </div>
            </div>
        </div>

    {{-- Edit Folder configs --}}
        @include('proofing.franchise.configure.folder-config')
    {{-- Edit Folder configs --}}

    {{-- Delete & Archive Job --}}
        @include('proofing.franchise.configure.archive-delete-job',['jobKeyHash' => $jobKeyHash])
    {{-- Delete & Archive Job --}}    

    {{--Modal--}}
    <!-- Modal -->
    <div class="modal fade" id="modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                </div>
                <div class="modal-body">
                    <img class="img-fluid mx-auto d-block">
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
    {{--Modal--}}

    {{-- @endif --}}
@else

    @include('proofing.franchise.flash-error')

@endif

@endsection

@if(isset($selectedJob))

    @section('js')
    <script src="{{ URL::asset('proofing-assets/vendors/js/flatpickr.js') }}"></script>
        <script>
            $(document).ready(function () {
                // const userTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
                // console.log(userTimezone);
                // console.log(window.createPopper)

                window.createPopper = Popper.createPopper;

                var modelTag;
                var fieldTag;
                var roleTag;

                var multiSelectOptionsDefault = {
                buttonWidth: '100%',
                buttonClass: 'btn btn-default border',
                onChange: function (option, checked, select) {
                    const $parent = $(option).parent();
                    modelTag = $parent.data('model');
                    fieldTag = $parent.data('field');
                    roleTag = $(option).val();

                    // Debounced call to minimize delay
                    debouncedInsertEmailNotification(modelTag, fieldTag, roleTag);
                },
            };

            // Grouped initialization
            const multiSelectSelectors = [
                '#proofing-timeline-start-date',
                '#proofing-timeline-warning-date',
                '#proofing-timeline-due-date',
                '#proofing-timeline-catchup-date',
                '#school-actions-modified',
                '#school-actions-completed',
                '#school-actions-unlocked',
                '#folder-actions-modified',
                '#folder-actions-completed',
                '#folder-actions-unlocked',
            ];

            // Initialize all multi-selects
            multiSelectSelectors.forEach((selector) => {
                $(selector).multiselect(multiSelectOptionsDefault);
            });
                
                /*
            //     Functions to send the date changes
            //     */
                // let startDateTimePickerInstance = $('#review_due_start_picker').data("DateTimePicker");
                // let warningDateTimePickerInstance = $('#review_due_warning_picker').data("DateTimePicker");
                // let dueDateTimePickerInstance = $('#review_due_picker').data("DateTimePicker");
                // let catchupDateTimePickerInstance = $('#review_due_catchup_picker').data("DateTimePicker");

                // if (startDateTimePickerInstance) {
                //     let initialValue = startDateTimePickerInstance.date();
                //     $('#review_due_start_picker').on('dp.change', function (e) {
                //         if (!e.oldDate || !e.date.isSame(initialValue)) {
                //             adjustReviewDates(e.date, 'proof_start');
                //         }
                //     });
                // }

                // if (warningDateTimePickerInstance) {
                //     let initialValue = warningDateTimePickerInstance.date();
                //     $('#review_due_warning_picker').on('dp.change', function (e) {
                //         if (!e.oldDate || !e.date.isSame(initialValue)) {
                //             adjustReviewDates(e.date, 'proof_warning');
                //         }
                //     });
                // }

                // if (dueDateTimePickerInstance) {
                //     let initialValue = dueDateTimePickerInstance.date();
                //     $('#review_due_picker').on('dp.change', function (e) {
                //         if (!e.oldDate || !e.date.isSame(initialValue)) {
                //             adjustReviewDates(e.date, 'proof_due');
                //         }
                //     });
                // }

                // if (catchupDateTimePickerInstance) {
                //     let initialValue = catchupDateTimePickerInstance.date();
                //     $('#review_due_catchup_picker').on('dp.change', function (e) {
                //         if (!e.oldDate || !e.date.isSame(initialValue)) {
                //             adjustReviewDates(e.date, 'proof_catchup');
                //         }
                //     });
                // }

               // Initialize Flatpickr for all relevant fields
                    $('.flatpickr-field').each(function () {
                        var $field = $(this);
                        $field.flatpickr({
                            enableTime: true,
                            dateFormat: "d/m/Y h:i K", // 12-hour format with AM/PM
                            time_24hr: false,
                            disableMobile: true,
                            onDayCreate: function(dObj, dStr, fp, dayElem) {
                                const today = new Date();
                                today.setHours(0, 0, 0, 0);
                                
                                // Disable all past dates
                                if (dayElem.dateObj < today) {
                                    // But if this is the currently selected date, don't grey it out so it stays blue
                                    var isSelected = fp.selectedDates.some(function(d) {
                                        return d.getFullYear() === dayElem.dateObj.getFullYear() &&
                                               d.getMonth() === dayElem.dateObj.getMonth() &&
                                               d.getDate() === dayElem.dateObj.getDate();
                                    });

                                    if (!isSelected) {
                                        dayElem.classList.add("flatpickr-disabled");
                                        dayElem.setAttribute("aria-disabled", "true");
                                    }
                                }
                            },
                            onClose: function (selectedDates, dateStr, instance) {
                                if (dateStr) {
                                    var selectedDate = $field.val();
                                    var fieldId = $field.attr('id'); // Use saved reference to get the ID
                                    var actionMap = {
                                        'review_due_start_picker': 'proof_start',
                                        'review_due_warning_picker': 'proof_warning',
                                        'review_due_picker': 'proof_due',
                                        'review_due_catchup_picker': 'proof_catchup',
                                    };
                                    var dataType = actionMap[fieldId];

                                    if (dataType === 'proof_start') {
                                        // Change handler may have already rejected + reverted; don't clear the error or re-save.
                                        if (typeof proofStartValidationBlocked !== 'undefined' && proofStartValidationBlocked) {
                                            return;
                                        }
                                        var startError = validateProofStartAgainstWarningAndDue(convertTo24HourFormat(dateStr || selectedDate));
                                        if (startError) {
                                            showProofingTimelineError(startError, dataType);
                                            return;
                                        }
                                        clearProofingStartDateError();
                                    }

                                    // Auto-set Due Date to 1 week after Catchup Date
                                    if (fieldId === 'review_due_catchup_picker') {
                                        const catchupDate = selectedDates[0];
                                        if (catchupDate) {
                                            const dueDate = new Date(catchupDate);
                                            dueDate.setDate(dueDate.getDate() + 7);
                                            
                                            const duePicker = document.querySelector('#review_due_picker')?._flatpickr;
                                            if (duePicker) {
                                                duePicker.setDate(dueDate, true);

                                                // Manually trigger email-send for the updated Due Date
                                                var jobHash = document.querySelector('input[name="jobHash"]').value;
                                                var targetUrl = base_url + "/franchise/config-job/proofing-timeline/email-send";
                                                var dueFormData = new FormData();
                                                dueFormData.append('date', convertTo24HourFormat(duePicker.formatDate(dueDate, "d/m/Y h:i K")));
                                                dueFormData.append('dataType', 'proof_due');
                                                dueFormData.append('jobHash', jobHash);
                                                sendAjaxRequest(targetUrl, dueFormData);
                                            }
                                        }
                                    }

                                    var jobHash = document.querySelector('input[name="jobHash"]').value;
                                    var targetUrl = base_url + "/franchise/config-job/proofing-timeline/email-send";
                                
                                    // Prepare formData here (adjust as needed)
                                    var formData = new FormData();
                                    formData.append('date', convertTo24HourFormat(selectedDate)); // Replace with actual data
                                    formData.append('dataType', dataType); // Replace with actual data
                                    formData.append('jobHash', jobHash); // Replace with actual data

                                    // Delay the catchup email send slightly if we also triggered a due date update
                                    var delay = (fieldId === 'review_due_catchup_picker') ? 600 : 0;
                                    setTimeout(function() {
                                        sendAjaxRequest(targetUrl, formData);
                                    }, delay);
                                } 
                            }
                        });
                    });

                    // Attach change event listeners to all fields
                    $('.flatpickr-field').on('change', function () {
                        var selectedDate = $(this).val(); // Get the value of the input (string)
                        var fieldId = $(this).attr('id'); // Get the ID of the field

                        // Map field ID to specific actions
                        var actionMap = {
                            'review_due_start_picker': 'proof_start',
                            'review_due_warning_picker': 'proof_warning',
                            'review_due_picker': 'proof_due',
                            'review_due_catchup_picker': 'proof_catchup',
                        };

                        // Call the function with the mapped action
                        if (actionMap[fieldId]) {
                            adjustReviewDates(convertTo24HourFormat(selectedDate), actionMap[fieldId]);
                        }
                    });

                    function convertTo24HourFormat(dateStr) {
                        if (!dateStr) return '';
                        
                        // Split the input string into date and time parts
                        const dateParts = dateStr.split(' '); // Expected: ["04/05/2026", "09:34", "PM"]
                        if (dateParts.length < 3) return dateStr; // Fallback if format is unexpected

                        const date = dateParts[0].split('/'); // ["04", "05", "2026"]
                        const time = dateParts[1].split(':'); // ["09", "34"]
                        const ampm = dateParts[2].toUpperCase(); // "PM" or "AM"

                        const hours = parseInt(time[0]); 
                        const minutes = time[1]; 
                        const seconds = '00'; 
                        
                        // Convert the hours to 24-hour format
                        let hour24 = hours;
                        if (ampm === 'PM' && hours !== 12) {
                            hour24 += 12; // Add 12 to convert PM hours (except for 12 PM which stays the same)
                        } else if (ampm === 'AM' && hours === 12) {
                            hour24 = 0; // Convert 12 AM to 00 (midnight)
                        }
                    
                        // Return the formatted date as YYYY-MM-DD HH:MM:SS
                        return `${date[2]}-${date[1]}-${date[0]} ${hour24.toString().padStart(2, '0')}:${minutes}:${seconds}`;
                    }
            });
        </script>

        <script>
            window.groupImageUploadUrl = @json(route('groupImage.uploadFile'));
            window.groupImageDeleteUrl = @json(route('groupImage.deleteFile'));
            window.groupImageWarmUrl = @json(route('groupImage.warmThumbs'));
            window.groupImageFolderKeys = @json($groupImageFolderKeys ?? []);
            window.groupImagePlaceholder = @json(asset('proofing-assets/img/traditionalGroupPlaceholderImage.png'));
        </script>
        
        <script src="{{ URL::asset('proofing-assets/js/proofing/configure.js') }}?v={{ filemtime(public_path('proofing-assets/js/proofing/configure.js')) }}"></script>
        <script src="{{ URL::asset('proofing-assets/vendors/moment/moment.js') }}"></script>
        <script src="{{ URL::asset('proofing-assets/vendors/bootstrap-multiselect-0.9.15/dist/js/bootstrap-multiselect.js') }}"></script>
        <script src="{{ URL::asset('proofing-assets/vendors/bootstrap-datetimepicker/js/bootstrap-datetimepicker.min.js') }}"></script>

    @stop

@endif