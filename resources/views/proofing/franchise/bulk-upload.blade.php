@extends('proofing.layouts.master')
@section('title', 'Bulk Upload Group Images')

@section('css')
    <link href="{{ asset('proofing-assets/vendors/dropzone-5.7.0/dist/min/basic.min.css') }}" rel="stylesheet">
    <link href="{{ asset('proofing-assets/vendors/dropzone-5.7.0/dist/min/dropzone.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('proofing-assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet" />
    <style>
        /* Select2 look matches 'Select School' on livewire/bulk-invite-users */
        .proofing-table .select2-container .select2-selection--single {
            height: 46px;
            border: 1px solid #D9DDE2;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            background: #fff;
        }
        .proofing-table .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 1.4;
            color: #273444;
            padding-left: 0.35rem;
        }
        .proofing-table .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 44px;
            right: 6px;
        }
    </style>
@stop

@php
    $groupImageMatchLocation = URL::signedRoute('bulkUpload.image', ['hash' => $jobHash, 'step' => 'match']);
@endphp

@section('content')
    @if(Session::has('selectedJob') && Session::has('selectedSeason'))

        {{-- Check user role --}}
        {{-- @if (auth()->user()->hasAnyRole(['superadmin', 'admin', 'franchise'])) --}}
            <!-- <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-header">
                        {{ __(':school Bulk Upload Group Images', ['school' => $selectedJob->ts_jobname]) }}
                    </h1>
                </div>
            </div> -->

            <div class="py-4 flex items-center justify-between">
                <h3 class="text-2xl">{{ __(':school Bulk Upload Group Images', ['school' => $selectedJob->ts_jobname]) }}</h3>
            </div>

            @php
                $cancelUrl = URL::signedRoute('proofing.dashboard', ['hash' => $jobHash]);
            @endphp

            @if($step === 'upload')
                <div class="row">
                    <div class="col-lg-12 m-auto">
                        <div class="folders index">
                            <div class="card proofing-box">
                                <div class="card-header">
                                    {{ __('Bulk Upload Group Images') }}
                                </div>
                                <div class="card-body">
                                    <div id="info-note-banner" class="info-note-banner w-50 mb-4 p-4" role="status" aria-live="polite">
                                        <div class="jobs-archive-left">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                                    <span class="info-note-heading">Upload Instructions</span>
                                                </div>
                                                    <ul class="list-disc pl-5">
                                                        <li>Drag multiple files from Windows Explorer or OSX Finder.</li>
                                                        <li>JPG and PNG images only - other files will be rejected including zip files.</li>
                                                        <li>There is a 15MB size limit per image.</li>
                                                        <li>Match Images to Folders in the next step.</li>
                                                    </ul>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Laravel form --}}
                                    <form method="POST" action="{{ route('groupImage.upload') }}" class="dropzone" id="dropzone-bulk-upload">
                                        @csrf
                                        <input type="hidden" name="upload_session" value="{{ $uploadSession }}">
                                        <input type="hidden" name="jobHash" value="{{ $jobHash }}">
                                    </form>
                                </div>
                                <div class="card-footer">
                                    <div class="row">
                                        <div class="col-12 m-auto d-flex justify-content-end align-items-center" style="gap:12px;">
                                            <a href="#" id="cancel-upload" class="btn-cancel-outline"
                                                data-cancel="true"
                                                data-upload_session="{{ $uploadSession }}"
                                                data-redirect-url="{{ $cancelUrl }}">{{ __('Cancel') }}</a>
                                            <a href="{{$groupImageMatchLocation}}" class="btn btn-primary btn-rounded"
                                            data-match="true" data-upload_session="{{ $uploadSession }}">
                                                {{ __('Next') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if($step === 'match')
                <div class="row">
                    <div class="col-lg-12 m-auto">
                        <div class="folders index">
                            <div class="card proofing-box">
                                <div class="card-header">
                                    {{ __('Match Images to Folders') }}
                                </div>
                                <div class="card-body">
                                    <div id="info-note-banner" class="info-note-banner w-50 mb-4 p-4" role="status" aria-live="polite">
                                        <div class="jobs-archive-left">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                                    <span class="info-note-heading">Matching Instructions</span>
                                                </div>
                                                    <ul class="list-disc pl-5">
                                                        <li>Pattern matching finds the closest match between Group Image and Folder names.</li>
                                                        <li>Select a Folder for each Group Image.</li>
                                                        <li>New Group Images will replace previously uploaded ones.</li>
                                                        <li>Select 'Discard Image' or 'No Match' for mistakes.</li>
                                                    </ul>
                                            </div>
                                        </div>
                                    </div>
        
                                    <div class="row">
                                        <div class="col-lg-8 col-xl-6">
                                            <table class="proofing-table">
                                                <thead>
                                                <tr>
                                                    <th class="idx-image" scope="col" width="40%">Group Image</th>
                                                    <th class="idx-folder" scope="col">Folder</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @php
                                                    $specialFolderOptions = [
                                                        'discard_image' => '----Discard Image----',
                                                        'no_match' => '----No Match----',
                                                    ];
                                                    $jobFolders = [];
                                                    foreach ($selectedJob->folders as $folder) {
                                                        $jobFolders[$folder->ts_folderkey] = $folder->ts_foldername;
                                                    }
                                                    $folderList = $specialFolderOptions + $jobFolders;

                                                    $normalizeMatchName = static function (string $value): string {
                                                        $value = pathinfo($value, PATHINFO_FILENAME) ?: $value;
                                                        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                                        // Filenames often use underscores where folder names use spaces
                                                        $value = str_replace(['_', '-'], ' ', $value);
                                                        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
                                                        return mb_strtolower($value);
                                                    };
                                                @endphp

                                                @foreach ($uploadedImages as $image)
                                                    @php
                                                        $imageName = basename($image);
                                                        $normalizedImageName = $normalizeMatchName($imageName);
                                                        $matchedFolderKey = 'no_match';

                                                        // Exact match only (after normalize). Avoid similar_text —
                                                        // "Year 8 - 2026" was falsely matching "Year 8 - 2024".
                                                        foreach ($jobFolders as $folderKey => $folderName) {
                                                            if ($normalizedImageName === $normalizeMatchName($folderName)) {
                                                                $matchedFolderKey = $folderKey;
                                                                break;
                                                            }
                                                        }
                                                    @endphp
                                                    <tr>
                                                        <td class="idx-image">
                                                            <img loading="lazy" src="{{ asset('storage/' . $image) }}"
                                                                class="mx-auto d-block group-image mt-3" style="max-width: 100%;" width='200' height='133'>
                                                            <p class="text-center mb-2">{{ $imageName }}</p>
                                                        </td>
                                                        <td class="idx-folder align-middle">
                                                            <select class="folder-select" style="width:100%"
                                                                    data-artifact-token="{{ $image }}">
                                                                @foreach ($folderList as $key => $name)
                                                                    <option value="{{ $key }}" @selected($key === $matchedFolderKey)>
                                                                        {{ $name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="row">
                                        <div class="col-12 m-auto">
                                            <form id="folder-matching-form" method="POST" action="{{ route('groupImage.submit') }}" class="d-flex justify-content-end align-items-center" style="gap:12px;">
                                                @csrf
                                                <input type="hidden" name="upload_session" value="{{ $uploadSession }}">
                                                <input type="hidden" name="jobHash" value="{{ $jobHash }}">
                                                <input type="hidden" name="artifact-to-folder-map" value="">
                                                <a href="#" id="cancel-upload" class="btn-cancel-outline"
                                                data-cancel="true"
                                                data-upload_session="{{ $uploadSession }}"
                                                data-redirect-url="{{ $cancelUrl }}">{{ __('Cancel') }}</a>
                                                <button type="submit" class="btn btn-primary btn-rounded">{{ __('Submit') }}</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        {{-- @endif --}}
    @else   
        @include('proofing.franchise.flash-error')
    @endif
@endsection

@section('js')
    <script src="{{ asset('proofing-assets/vendors/dropzone-5.7.0/dist/min/dropzone.min.js') }}"></script>
    <script src="{{ URL::asset('proofing-assets/plugins/select2/js/select2.min.js') }}"></script>
    <script>
        // Re-encode before upload: Cloudflare WAF sometimes 403s specific camera JPEGs
        // (cf-mitigated: challenge) when raw multipart bodies contain false-positive patterns.
        function normalizeProofingUploadFile(file) {
            return new Promise(function (resolve, reject) {
                var objectUrl = URL.createObjectURL(file);
                var image = new Image();

                image.onload = function () {
                    URL.revokeObjectURL(objectUrl);

                    var width = image.naturalWidth;
                    var height = image.naturalHeight;
                    if (!width || !height) {
                        reject(new Error('Invalid image dimensions.'));
                        return;
                    }

                    var maxSide = 4500;
                    var scale = Math.min(1, maxSide / Math.max(width, height));
                    width = Math.max(1, Math.round(width * scale));
                    height = Math.max(1, Math.round(height * scale));

                    var canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    var context = canvas.getContext('2d');
                    context.fillStyle = '#ffffff';
                    context.fillRect(0, 0, width, height);
                    context.drawImage(image, 0, 0, width, height);

                    canvas.toBlob(function (blob) {
                        if (!blob) {
                            reject(new Error('Failed to prepare the image for upload.'));
                            return;
                        }
                        var baseName = (file.name || 'image').replace(/\.[^.]+$/, '');
                        resolve(new File([blob], baseName + '.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        }));
                    }, 'image/jpeg', 0.92);
                };

                image.onerror = function () {
                    URL.revokeObjectURL(objectUrl);
                    reject(new Error('Failed to read the selected image.'));
                };

                image.src = objectUrl;
            });
        }

        function isCloudflareUploadBlock(xhr, message) {
            if (xhr && typeof xhr.getResponseHeader === 'function') {
                var mitigated = xhr.getResponseHeader('cf-mitigated');
                if (mitigated) {
                    return true;
                }
            }
            var body = (xhr && xhr.responseText) ? xhr.responseText : '';
            if (body.indexOf('challenges.cloudflare.com') !== -1 || body.indexOf('cf-browser-verification') !== -1) {
                return true;
            }
            return typeof message === 'string' && message.toLowerCase().indexOf('just a moment') !== -1;
        }

        function fileToBase64(file) {
            return new Promise(function (resolve, reject) {
                var reader = new FileReader();
                reader.onload = function () {
                    var dataUrl = reader.result || '';
                    resolve(typeof dataUrl === 'string' && dataUrl.indexOf(',') !== -1
                        ? dataUrl.split(',')[1]
                        : dataUrl);
                };
                reader.onerror = function () {
                    reject(new Error('Failed to prepare the image for upload.'));
                };
                reader.readAsDataURL(file);
            });
        }

        Dropzone.options.dropzoneBulkUpload = {
            url: "{{ route('groupImage.upload') }}",
            autoProcessQueue: false,
            acceptedFiles: ".jpg,.jpeg,.png,.JPG,.JPEG,.PNG",
            maxFilesize: 15, // MB
            // Default is 10MB — larger files still upload but show a grey box with no preview.
            maxThumbnailFilesize: 15,
            // One file per request keeps PHP memory under the 128MB limit during large batches
            parallelUploads: 1,
            timeout: 180000,
            createImageThumbnails: true,

            init: function () {
                var dz = this;
                var uploadUrl = "{{ route('groupImage.upload') }}";
                var uploadSession = @json($uploadSession);
                var jobHash = @json($jobHash);
                var csrfToken = "{{ csrf_token() }}";

                this.on("addedfile", function (file) {
                    var ext = (file.name.split('.').pop() || '').toLowerCase();

                    if (!["jpg", "jpeg", "png"].includes(ext)) {
                        if (!file.__mspAlertShown) {
                            file.__mspAlertShown = true;
                            alert("Invalid file type. Only JPG and PNG images are allowed.");
                        }
                        this.removeFile(file);
                        return;
                    }

                    if (file.size > 15 * 1024 * 1024) {
                        if (!file.__mspAlertShown) {
                            file.__mspAlertShown = true;
                            alert("Each image must be 15MB or smaller.");
                        }
                        this.removeFile(file);
                        return;
                    }

                    if (file.__mspUploading) {
                        return;
                    }
                    file.__mspUploading = true;

                    normalizeProofingUploadFile(file)
                        .then(function (normalized) {
                            return fileToBase64(normalized).then(function (base64) {
                                return $.ajax({
                                    type: "POST",
                                    url: uploadUrl,
                                    contentType: "application/json",
                                    processData: false,
                                    data: JSON.stringify({
                                        file_base64: base64,
                                        filename: normalized.name,
                                        upload_session: uploadSession,
                                        jobHash: jobHash,
                                        _token: csrfToken
                                    }),
                                    headers: {
                                        "X-CSRF-TOKEN": csrfToken,
                                        "Accept": "application/json",
                                        "X-Requested-With": "XMLHttpRequest"
                                    },
                                    timeout: 180000,
                                    xhr: function () {
                                        var xhr = $.ajaxSettings.xhr();
                                        if (xhr.upload) {
                                            xhr.upload.addEventListener("progress", function (e) {
                                                if (e.lengthComputable) {
                                                    var pct = (e.loaded / e.total) * 100;
                                                    dz.emit("uploadprogress", file, pct, e.loaded);
                                                }
                                            });
                                        }
                                        return xhr;
                                    }
                                });
                            });
                        })
                        .then(function () {
                            dz.emit("success", file);
                            dz.emit("complete", file);
                        })
                        .catch(function (err) {
                            var xhr = err && typeof err.status === "number" ? err : null;
                            var message = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                                ? xhr.responseJSON.message
                                : ((err && err.message) ? err.message : "Upload failed.");
                            dz.emit("error", file, message, xhr);
                            dz.emit("complete", file);
                        });
                });

                this.on("error", function (file, message, xhr) {
                    if (file.__mspAlertShown) {
                        this.removeFile(file);
                        return;
                    }
                    file.__mspAlertShown = true;

                    var isTooBig = file.size > 15 * 1024 * 1024
                        || (typeof message === 'string' && message.toLowerCase().includes('file is too big'));
                    var status = xhr && xhr.status;

                    var alertMessage;
                    if (isTooBig) {
                        alertMessage = "Each image must be 15MB or smaller.";
                    } else if (status === 403 || isCloudflareUploadBlock(xhr, message)) {
                        alertMessage = "Upload blocked by Cloudflare security for this file. Try again, or export/re-save the image as a standard JPG and upload that copy.";
                    } else if (status === 401 || status === 419) {
                        alertMessage = "Your session has expired. Please refresh the page and try again.";
                    } else if (typeof message === 'string' && message.length && !message.toLowerCase().includes('server responded')) {
                        alertMessage = message;
                    } else {
                        alertMessage = "Upload failed. Only JPG and PNG images are allowed.";
                    }

                    alert(alertMessage);
                    this.removeFile(file);
                });
            }
        };
        $(document).ready(function () {
            $('.folder-select').select2({ width: '100%' });

            $('#folder-matching-form').on('submit', function (e) {
                e.preventDefault(); // Prevent default form submission

                let mapping = {};
                $('.folder-select').each(function () {
                    let artifactToken = $(this).attr('data-artifact-token'); // Prefer attr over .data() for path strings
                    let folderKey = $(this).val(); // Selected folder key (matched to ts_foldername)
                    if (artifactToken) {
                        mapping[artifactToken] = folderKey;
                    }
                });

                // Store the mapping as JSON in the hidden input field
                $('input[name="artifact-to-folder-map"]').val(JSON.stringify(mapping));

                // Now submit the form
                this.submit(); // Submit the form after setting the mapping
            });

            $('#cancel-upload').on('click', function (e) {
                e.preventDefault(); // Prevent default action

                // Get the upload session value
                var uploadSession = $(this).data('upload_session');
                var redirectUrl = $(this).data('redirect-url'); // Get the dynamic redirect URL

                // Confirm the action (optional)
                if (!confirm('Are you sure you want to cancel and delete the uploaded images?')) {
                    return;
                }

                // Make the AJAX request
                $.ajax({
                    url: "{{ route('groupImage.delete') }}",  // Route for deletion
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",  // Include CSRF token
                        upload_session: uploadSession  // Send the upload session as data
                    },
                    success: function (response) {
                        // Redirect to proofing upon successful deletion
                        window.location.href = redirectUrl ? redirectUrl : "{{ route('proofing') }}";
                    },
                    error: function (xhr, status, error) {
                        // Handle the error response
                        alert('An error occurred while deleting the images.');
                    }
                });
            });
        });
    </script>
@stop
