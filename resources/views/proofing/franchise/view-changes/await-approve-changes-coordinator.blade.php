@extends('proofing.layouts.master')
@section('title', 'View Unapproved Changes')

@section('css')
    <link href="{{ URL::asset('proofing-assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet" />
@stop

@section('content')

    @php
        use Illuminate\Support\Facades\Crypt;
        use Illuminate\Support\Str;
    @endphp

    @if(Session::has('selectedJob') && Session::has('selectedSeason'))
    
        <div class="row">
            <div class="col-lg-12">
                <h1 class="page-header">
                    {{ __('Unapproved Changes To People In :name', ['name' => $selectedJob->ts_jobname]) }}
                </h1>
            </div>
        
            <div class="col-12 mb-3">
                @php
                    $btnAttrCancel = [
                        "class" => "btn btn-primary float-right pl-4 pr-4",
                    ];
                    if ($selectedJob) {
                        $urlDone = URL::signedRoute('proofing.dashboard', ['hash' => Crypt::encryptString($selectedJob->ts_jobkey)]);
                    } else {
                        $urlDone = route('proofing');
                    }
                    $image_url = asset('proofing-assets/img/subject-image.png');   
                @endphp
        
                <a href="{{ $urlDone }}" class="{{ $btnAttrCancel['class'] }}">{{ __('Done') }}</a>
            </div>
        </div>

        @if (count($schoolNameChange) !== 0)
            <div id="info-note-banner" class="info-note-banner w-50 mb-4 p-4" role="status" aria-live="polite">
                <div class="jobs-archive-left">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="info-note-heading">NOTE</span>
                        </div>
                        <p class="mb-2">Most changes are automatically approved, however, the following types of changes need the approval of a Photo Coordinator:</p>
                        <ul class="list-disc pl-5 mb-3">
                            <li>Moving a Person between Classes or Groups.</li>
                            <li>Removal of a photo due to a Person leaving the School.</li>
                            <li>Removal of a photo for reasons such as infringement or child protection.</li>
                            <li>Change of photo.</li>
                            <li>People absent on photo day.</li>
                            <li>School name in TNJ.</li>
                        </ul>
                        <div class="info-note-callout">
                            These changes will not show in your reports till they are approved. Please contact a Photo Coordinator and have them approve the changes.
                        </div>
                    </div>
                </div>
            </div>
            @php $jobHash = Crypt::encryptString($selectedJob->ts_jobkey); @endphp
            <div class="row">
                <div class="col-lg-12">
                    <div class="card proofing-box">
                        <div class="card-header">
                            {{ __('Verify School Name') }}
                        </div>
                        <div class="card-body">
                            @if (count($subjectChanges) === 0)
                                <div class="row">
                                    <div class="col-lg-12 mb-3">
                                        <span id="approval-acknowledge" class="p-2"></span>&nbsp;
                                    </div>
                                </div>
                            @endif
                            <table class="proofing-table">
                                <thead>
                                    <tr>
                                        <th scope="col">School Name</th>
                                        <th scope="col">Issue Type</th>
                                        <th scope="col">Note</th>
                                        <th scope="col">Change Requested</th>
                                        <th scope="col">By User</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($schoolNameChange as $change)
                                        @php
                                            $rowIdSelector = 'school-name-' . $change->id;
                                            $signedUrl = URL::signedRoute('subject-change-coordinator.submitApproveChangeCoordinator', ['hash' => $jobHash]);
                                        @endphp
                                        <tr id="{{ $rowIdSelector }}">
                                            <td>{{ $change->change_to ?: $change->change_from }}</td>
                                            <td>{{ $change->external_issue_name }}</td>
                                            <td>{{ $change->notes }}</td>
                                            <td>{{ $change->change_datetime ? \Carbon\Carbon::parse($change->change_datetime)->format('Y-m-d H:i:s') : '' }}</td>
                                            <td>{{ $change->user?->firstname }} {{ $change->user?->lastname }}</td>
                                            <td>
                                                <a href="#" data-signed-url="{{ $signedUrl }}" data-issue-type="School Name" data-full-name="{{ $selectedJob->ts_jobname }}" data-toggle="modal" data-target="#ModifyApproval_Modal" data-row-selector="{{ $rowIdSelector }}" data-skhash="{{ sha1($selectedJob->ts_jobkey) }}" data-skencrypted="{{ $jobHash }}" data-correction-id="{{ $change->id }}" data-action="approve">Approve</a> |
                                                <a href="#" data-signed-url="{{ $signedUrl }}" data-issue-type="School Name" data-change-from="{{ $change->change_from }}" data-full-name="{{ $selectedJob->ts_jobname }}" data-toggle="modal" data-target="#ModifyApproval_Modal" data-row-selector="{{ $rowIdSelector }}" data-skhash="{{ sha1($selectedJob->ts_jobkey) }}" data-skencrypted="{{ $jobHash }}" data-correction-id="{{ $change->id }}" data-action="modify">Modify</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        
        @if (count($subjectChanges) !== 0)
            <div class="row">
                <div class="col-lg-12">
                    <div class="card proofing-box">
                        <div class="card-header">
                            {{ __('Changes to People') }}
                        </div>
                        <div class="card-body">
                            <div id="changes-table-wrapper" class="{{ count($subjectChanges) === 0 ? 'd-none' : '' }}">
                                <table class="proofing-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">
                                                Name
                                                <a href="#" class="small people-photos-hide d-inline">(Hide Photos)</a>
                                                <a href="#" class="small people-photos-show d-none">(Show Photos)</a>
                                            </th>
                                            <th scope="col">Issue Type</th>
                                            <th scope="col">Note</th>
                                            <th scope="col">Change Requested</th>
                                            <th scope="col">By User</th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="changes-table-body">
                                        @foreach($subjectChanges as $subjectChange)
                                        @php
                                            // $folderKey = implode("-", $attachedFolderNames[$subjectChange->ts_subjectkey]['keys']);
                                            $skHash = sha1($subjectChange->ts_subjectkey);
                                            $hash = Crypt::encryptString($subjectChange->ts_subjectkey);
                                            $rowIdSelector = sha1(json_encode($subjectChange));
                                            if ($subjectChange->ts_subjectkey != '' && $selectedJob->ts_jobkey != '' && $subjectChange->images) {
                                                $image_url = route('serve.image', ['fileOrigin' => 'subjects', 'filename' => $hash, 'jobKey' => Crypt::encryptString($selectedJob->ts_jobkey)]); 
                                            }else{
                                                $image_url = asset('proofing-assets/img/subject-image.png');
                                            }
                                            $folderFromKey = null;
                                            if ($subjectChange->external_issue_name === 'Class') {
                                                $folderId = (int) str_replace('Folder From: ', '', (string) $subjectChange->change_from);
                                                $folderFromKey = $classFolderKeysById[$folderId] ?? null;
                                            }
                                        @endphp
                                        
                                        <tr id="{{ $rowIdSelector }}">
                                            <td class="text-center pt-2 pb-1">
                                                <div class="person-pic-wrapper d-inline">
                                                    {{-- <img src="{{ $image_url }}" class="mx-auto d-block" style="max-width: 100%; max-height: 90px;" alt="Subject Image"> --}}
                                                    <img style="max-width: 100%; max-height: 90px;" class="lazyload mx-auto d-block" src="{{ $image_url }}" data-src="{{ $image_url }}" alt="Subject Image">
                                                </div>
                                                {{ $subjectChange->firstname }} {{ $subjectChange->lastname }}
                                            </td>
                                            <td>{{ $subjectChange->external_issue_name }}</td>
                                            <td>{{ $subjectChange->notes }}</td>
                                            <td>{{ \Carbon\Carbon::parse($subjectChange->change_datetime)->format('Y-m-d H:i:s') }}</td>
                                            <td>{{ $subjectChange->user->firstname }} {{ $subjectChange->user->lastname }}</td>
                                            <td>
                                                @php
                                                    // A Class-change with no destination folder chosen is stored as the
                                                    // literal "Folder To: " (see ProofingChangelogService::SUBJECT_ISSUE_CLASS,
                                                    // which appends $requestData['folder_issue'] - empty when none was picked).
                                                    // Approving it would apply an empty/invalid folder id downstream, so
                                                    // Approve is hidden for that case. Reject doesn't touch change_to at all
                                                    // (rejectProofingChangelogById() just flips a status flag), so it stays
                                                    // available regardless - a coordinator must still be able to dismiss an
                                                    // incomplete request without being forced through Modify.
                                                    $hasValidDestination = $subjectChange->change_to !== 'Folder To: ';
                                                @endphp
                                                @if($subjectChange->external_issue_name == 'Picture' || $subjectChange->external_issue_name == 'Class')
                                                    <a id="modify" href="#" @if($subjectChange->external_issue_name == 'Class' && $folderFromKey) data-change-from = "{{ Crypt::encryptString($folderFromKey) }}" @endif data-signed-url="{{ URL::signedRoute('subject-change-coordinator.submitApproveChangeCoordinator', ['hash' => $hash]) }}" data-issue-type = "{{ $subjectChange->external_issue_name }}" @if($subjectChange->external_issue_name == 'Picture') data-issue-id = "{{$pictureissueID}}" @elseif($subjectChange->external_issue_name == 'Class') data-issue-id = "{{$folderissueID}}" @endif data-full-name = "{{ $subjectChange->firstname }} {{ $subjectChange->lastname }}" data-toggle="modal" data-target="#ModifyApproval_Modal" data-row-selector="{{ $rowIdSelector }}" data-skhash="{{ $skHash }}" data-skencrypted="{{ $hash }}" data-correction-id="{{$subjectChange->id}}" data-action="modify">Modify</a> | 
                                                @endif
                                                @if($hasValidDestination)
                                                    <a href="#" data-signed-url="{{ URL::signedRoute('subject-change-coordinator.submitApproveChangeCoordinator', ['hash' => $hash]) }}" data-issue-type = "{{ $subjectChange->external_issue_name }}" data-full-name = "{{ $subjectChange->firstname }} {{ $subjectChange->lastname }}" data-toggle="modal" data-target="#ModifyApproval_Modal" data-row-selector="{{ $rowIdSelector }}" data-skhash="{{ $skHash }}" data-skencrypted="{{ $hash }}" data-correction-id="{{$subjectChange->id}}" data-action="approve">Approve</a> | 
                                                @endif
                                                <a href="#" data-signed-url="{{ URL::signedRoute('subject-change-coordinator.submitApproveChangeCoordinator', ['hash' => $hash]) }}" data-issue-type = "{{ $subjectChange->external_issue_name }}" data-full-name = "{{ $subjectChange->firstname }} {{ $subjectChange->lastname }}" data-toggle="modal" data-target="#ModifyApproval_Modal" data-row-selector="{{ $rowIdSelector }}" data-skhash="{{ $skHash }}" data-skencrypted="{{ $hash }}" data-correction-id="{{$subjectChange->id}}" data-action="reject">Reject</a>
                                            </td>
                                        </tr>
                                        @endforeach
                                        <tr id="no-changes-message" class="{{ count($subjectChanges) !== 0 ? 'd-none' : '' }}">
                                            <td colspan="6" class="text-center py-3 text-muted fw-semibold">{{ __('No Changes Found...') }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (count($subjectChanges) !== 0 || count($schoolNameChange) !== 0)
            <div class="modal fade" id="ModifyApproval_Modal" tabindex="-1" role="dialog" aria-labelledby="ModifyApprovalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="ModifyApproval_Modal_Title">Modify Approval</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <div id="folder-issue-wrapper" class="d-none mt-4 mb-4">
                                        <label for="folder_issue" class="m-0">Do you know which Class/Group they belong to? If so, select from below.</label>
                                        <select name="folder_issue" id="folder_issue" class="form-control">
                                            @foreach($allFolders as $key => $allFolder)
                                                <option value="{{ $allFolder->id }}">{{ $allFolder->ts_foldername }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div id="picture-issue-wrapper" class="d-none mt-4 mb-4">
                                        <label for="picture_issue" class="m-0">Do you know who this is? Type their name below.</label>
                                        <input type="text" name="picture_issue" id="picture_issue" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div id="school-name-issue-wrapper" class="d-none mt-4 mb-4">
                                        <label for="school_name" class="m-0">Type the correct school name below.</label>
                                        <input type="text" name="school_name" id="school_name" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div id="approve-issue-wrapper" class="d-none mt-4 mb-4">
                                        Are you sure you would like to Approve this change?
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div id="reject-issue-wrapper" class="d-none mt-4 mb-4">
                                        Are you sure you would like to Reject this change?
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button id="send-correction" type="button" class="btn btn-primary" data-dismiss="modal">Save & Approve</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    
    @else

        @include('proofing.franchise.flash-error')

    @endif

@endsection

@section('js')

    <script src="{{ URL::asset('proofing-assets/plugins/select2/js/select2.min.js') }}"></script>
    <script>
        // Capture the jQuery instance select2 was just loaded onto (the deferred Vite bundle may replace window.$).
        (function (jq) {
            jq(function () {
                var $folderIssue = jq('#folder_issue');
                if ($folderIssue.length) {
                    $folderIssue.select2({
                        width: '100%',
                        dropdownParent: jq('#ModifyApproval_Modal')
                    });
                }
            });
        })(window.jQuery);
    </script>
    <script>
        $(document).ready(function () {
            var linkHide = $(".people-photos-hide");
            var linkShow = $(".people-photos-show");
            var picWrapper = $(".person-pic-wrapper");

            linkHide.on('click', function () {
                linkHide.toggleClass("d-none d-inline");
                linkShow.toggleClass("d-inline d-none");
                picWrapper.toggleClass("d-none d-inline");
            });

            linkShow.on('click', function () {
                linkHide.toggleClass("d-none d-inline");
                linkShow.toggleClass("d-inline d-none");
                picWrapper.toggleClass("d-none d-inline");
            });

            $('#ModifyApproval_Modal').on('hidden.bs.modal', function () {
                $(this).find('#picture_issue').val('');
                $(this).find('#folder_issue').prop('selectedIndex', 0).trigger('change');
            });

            var currentSignedUrl = ''; // Global variable within $(document).ready scope
            $('#ModifyApproval_Modal').on('show.bs.modal', function (event) {

                var modal = $(this);
                var button = $(event.relatedTarget);
                var currentSignedUrl = button.data('signed-url'); // Grab the pre-generated signed URL
                var skHash = button.data('skhash'); // Extract info from data-* attributes
                var skEncrypted = button.data('skencrypted'); // Extract info from data-* attributes
                var subjectFullName = button.data('full-name'); // Extract info from data-* attributes
                var issueType = button.data('issue-type'); // Extract info from data-* attributes
                var issueID = button.data('issue-id'); // Extract info from data-* attributes
                var subjectCorrectionID = button.data('correction-id'); // Extract info from data-* attributes
                var rowSelector = button.data('row-selector'); // Extract info from data-* attributes
                var approvalAction = button.data('action'); // Extract info from data-* attributes

                modal.find("#picture-issue-wrapper").addClass('d-none');
                modal.find("#folder-issue-wrapper").addClass('d-none');
                modal.find("#approve-issue-wrapper").addClass('d-none');
                modal.find("#reject-issue-wrapper").addClass('d-none');
                modal.find("#school-name-issue-wrapper").addClass('d-none');

                if (approvalAction === 'modify' && issueType === 'School Name') {
                    modal.find("#ModifyApproval_Modal_Title").html("Modify School Name");
                    modal.find("#send-correction").html("Modify & Approve");
                    modal.find("#school_name").val(button.data('change-from') || '');
                    modal.find("#school-name-issue-wrapper").removeClass('d-none');
                } else if (approvalAction === 'modify' && issueType === 'Class') {
                    modal.find("#ModifyApproval_Modal_Title").html("Modify Approval for " + subjectFullName);
                    modal.find("#send-correction").html("Modify & Approve");
                    modal.find("#folder-issue-wrapper").removeClass('d-none');
                } else if (approvalAction === 'modify' && issueType === 'Picture') {
                    modal.find("#ModifyApproval_Modal_Title").html("Modify Approval for " + subjectFullName);
                    modal.find("#send-correction").html("Modify & Approve");
                    modal.find("#picture-issue-wrapper").removeClass('d-none');
                } else if (approvalAction === 'approve') {
                    modal.find("#ModifyApproval_Modal_Title").html("Approve Changes to " + subjectFullName);
                    modal.find("#send-correction").html("Approve");
                    modal.find("#approve-issue-wrapper").removeClass('d-none');
                } else if (approvalAction === 'reject') {
                    modal.find("#ModifyApproval_Modal_Title").html("Reject Changes to " + subjectFullName);
                    modal.find("#send-correction").html("Reject");
                    modal.find("#reject-issue-wrapper").removeClass('d-none');
                }

                $('#send-correction').off('click').on('click', function () {
                    send();
                })

                function send() {
                    var targetUrl = currentSignedUrl;

                    var picture_issue = '';
                    var folder_issue = '';
                    var formData = new FormData();

                    if (issueType === 'Class') {
                        folder_issue = $('#folder_issue').val()
                        const modifyEl = document.getElementById('modify');

                        if (modifyEl.hasAttribute('data-change-from')) {
                            const fkEncrypted = modifyEl.getAttribute('data-change-from');
                            formData.append("folder_key_encrypted", fkEncrypted);
                        }

                    } else if (issueType === 'Picture') {
                        picture_issue = $('#picture_issue').val()
                    }

                    if (issueType === 'School Name') {
                        formData.append("school_name", $('#school_name').val());
                        formData.append("issue_type", issueType);
                    }

                    formData.append("subject_key_hash", skHash);
                    formData.append("subject_key_encrypted", skEncrypted);
                    formData.append("subject_correction_id", subjectCorrectionID);
                    if(issueID){
                        formData.append("subjects_questions", issueID);
                    }
                    formData.append("action", approvalAction);
                    formData.append("picture_issue", picture_issue);
                    formData.append("folder_issue", folder_issue);

                    formData.append("_token", $('meta[name="csrf-token"]').attr('content'));

                    $.ajax({
                        type: "POST",
                        url: targetUrl,
                        async: true,
                        data: formData,
                        cache: false,
                        contentType: false,
                        processData: false,
                        timeout: 60000,

                        success: function (response) {  
                            let parsedResponse = typeof response === 'string' ? JSON.parse(response) : response;
                            if (parsedResponse.success === true) {
                                let acknowledgeMessage = '';
                                let backgroundColor = '';
                                let alertClass = '';

                                switch(parsedResponse.action) {
                                    case 'approve':
                                        backgroundColor = "#83f28f";
                                        acknowledgeMessage = "The Approval has been noted.";
                                        alertClass = "bg-success";
                                        break;
                                    case 'reject':
                                        backgroundColor = "#FF6865";
                                        acknowledgeMessage = "The rejection has been noted.";
                                        alertClass = "bg-danger";
                                        break;
                                    case 'modify':
                                        backgroundColor = "#83f28f";
                                        acknowledgeMessage = "The Modification has been noted.";
                                        alertClass = "bg-success";
                                        break;
                                    default:
                                        backgroundColor = "#ffffff"; // default or neutral color
                                        acknowledgeMessage = "Unknown action.";
                                        alertClass = "bg-warning";
                                        break;
                                }

                                $('#' + rowSelector).fadeOut(1000, function() {
                                    $(this).remove();
                                    if ($('#changes-table-body tr:not(#no-changes-message)').length === 0) {
                                        $('#no-changes-message').removeClass('d-none');
                                    }
                                });
                                $('#approval-acknowledge')
                                    .removeClass("bg-success bg-info bg-warning bg-danger")
                                    .addClass(alertClass)
                                    .html(acknowledgeMessage).fadeIn(500).delay(3000).fadeOut(500);
                            } else {
                                $('#approval-acknowledge')
                                    .removeClass("bg-success bg-info bg-warning bg-danger")
                                    .addClass("bg-danger")
                                    .html("Sorry, something went wrong, please try again.").fadeIn(500).delay(3000).fadeOut(500);
                            }
                        },
                        error: function (e) {
                                //alert("An error occurred: " + e.responseText.message);
                                // console.log(e);
                        }
                    })
                }
            });
        });
    </script>

@stop

