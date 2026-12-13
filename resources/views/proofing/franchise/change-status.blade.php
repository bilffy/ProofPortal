
@extends('proofing.layouts.master')
@section('title', 'Change Proofing Statuses')

@section('css')
<style>
    @include('proofing.franchise.emails._page_search_styles')
    .folder-status-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
    .folder-status-controls { display: flex; align-items: center; gap: 0.75rem; }
    .folder-status-row .emails-page-select { min-width: 20rem; }
</style>

@stop

@section('content')

@if(Session::has('selectedJob') && Session::has('selectedSeason'))
    @php
        $doneUrl = $selectedJob ? URL::signedRoute('proofing.dashboard', ['hash' => Crypt::encryptString($selectedJob->ts_jobkey)]) : route('proofing');
    @endphp
    <div class="row">
        <div class="col-lg-12">
            <div class="reports">
                <div class="py-4 mb-5 flex items-center justify-between">
                    <h3 class="text-2xl">{{ __('Change Proofing Statuses') }}</h3>
                    <a href="{{ $doneUrl }}" class="btn btn-primary">{{ __('Done') }}</a>
                </div>
                <div class="card proofing-box mb-4">
                    <div class="card-header">
                        {{ __('Alter the Review Status of the Job') }}
                    </div>
                    <div class="card-body">
                        <table class="proofing-table">
                            <thead>
                            <tr>
                                <th scope="col">{{ __('Job Name') }}</th>
                                <th scope="col" class="text-center">{{ __('Current Status') }}</th>
                                <th scope="col" class="text-center">{{ __('Change Job Status') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td class="align-middle">{{ $selectedJob->ts_jobname }}</td>
                                <td class="align-middle text-center">{{ $selectedJob->reviewStatuses->status_external_name }}</td>
                                <td class="align-middle text-center">
                                    @php 
                                        $counter = 0; 
                                        $jobIdHash = Crypt::encryptString($selectedJob->ts_job_id);
                                    @endphp
                                    @foreach ($reviewStatusesNewList as $statusKey => $reviewStatusesNewItem)
                                        @php
                                            $confirmMsg = __('Are you sure you want to change the status from :currentStatus to :newStatus?', [
                                                'currentStatus' => $selectedJob->reviewStatuses->status_external_name,
                                                'newStatus' => $reviewStatusesNewItem
                                            ]);
                                        @endphp
                                        
                                        @if(
                                            $statusKey != $selectedJob->reviewStatuses->id &&
                                            ($statusKey != $completeStatus || ($selectedJob->reviewStatuses->id != $locked && $selectedJob->reviewStatuses->id != $archived))
                                        )
                                            @if ($counter > 0)
                                                | 
                                            @endif
                                            <a href="#" class="change-job-status" data-job = "{{ $jobIdHash }}" data-value="{{ $statusKey }}" data-confirm-msg="{{ $confirmMsg }}">{{ __($reviewStatusesNewItem) }}</a>
                                            @php $counter++; @endphp
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card proofing-box">
                    <div class="card-header">
                        @if($selectedJob->reviewStatuses->id === $locked || $selectedJob->reviewStatuses->id === $archived)
                            <span class="alert alert-warning p-1 mb-0">To Unlock the Folder, you need to unlock the Job.</span>
                        @else
                            <div class="folder-status-row">
                                <span>{{ __('Alter the Review Status of the Folder') }}</span>
                                <div class="folder-status-controls">
                                    <select id="folder_status" name="folder_status" class="emails-page-select">
                                        <option value="">--Please Select Folder Status--</option>
                                        @foreach ($reviewStatusesNewList as $key => $reviewStatusesNewItem)
                                            <option value="{{ $key }}">{{ $reviewStatusesNewItem }}</option>
                                        @endforeach
                                    </select>
                                    <a href="#" class="btn btn-primary" data-job = "{{ $jobIdHash }}" id="change-folder-status">Apply</a>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        <table class="proofing-table" id="folder-table">
                            <thead>
                            <tr>
                                @if($selectedJob->reviewStatuses->id !== $locked && $selectedJob->reviewStatuses->id !== $archived)
                                    <th scope="col" style="width: 50px;" class="text-center"><input type="checkbox" id="check_all" class="mt-2 ml-0 mr-0"></th>
                                @endif
                                <th scope="col">{{ __('Folder Name') }}</th>
                                <th scope="col" class="text-center">{{ __('Current Status') }}</th>
                                {{-- <th scope="col" class="text-center">{{ __('Change Folder Status') }}</th> --}}
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($selectedFolders as $folder)
                                <tr class="folder-row">
                                    @if($selectedJob->reviewStatuses->id !== $locked && $selectedJob->reviewStatuses->id !== $archived)
                                        <td class="align-middle text-center"><input type="checkbox" value="{{ Crypt::encryptString($folder->ts_folder_id) }}" class="mt-2 ml-0 mr-0 folder-checkbox"></td>
                                    @endif
                                    <td class="align-middle">{{ $folder->ts_foldername }}</td>
                                    <td class="align-middle text-center">{{ $folder->reviewStatuses->status_external_name }}</td>
                                    {{-- <td class="align-middle text-center">
                                        @php $reviewStatusCounter = 0; @endphp
                                        @foreach ($reviewStatusesNewList as $statusKey => $reviewStatusesNewItem)
                                            @php
                                                $confirmFolderMsg = __('Are you sure you want to change the status from :currentStatus to :newStatus?', [
                                                    'currentStatus' => $folder->reviewStatuses->status_external_name,
                                                    'newStatus' => $reviewStatusesNewItem
                                                ]);
                                            @endphp

                                            @if(
                                                $folder->reviewStatuses->status_external_name !== $reviewStatusesNewItem &&
                                                ($statusKey !== $completeStatus || ($folder->reviewStatuses->id !== $locked && $folder->reviewStatuses->id !== $archived))
                                            )
                                                @if ($reviewStatusCounter > 0)
                                                    | 
                                                @endif
                                                <a href="#" class="change-single-folder-status" data-job = "{{ $jobKey }}" data-folder = "{{ Crypt::encryptString($folder->ts_folder_id) }}" data-value="{{ $statusKey }}"  data-confirm-msg="{{ $confirmFolderMsg }}">{{ __($reviewStatusesNewItem) }}</a>
                                                @php $reviewStatusCounter++; @endphp
                                            @endif
                                        @endforeach
                                    </td> --}}
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="proofing-pager" id="folder-pager"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    @include('proofing.franchise.flash-error')
@endif
@endsection

@section('js')
<script src="{{ URL::asset('proofing-assets/js/proofing/proofing-pager.js') }}"></script>
<script>
    $(document).ready(function () {
        proofingPaginate({ rows: '#folder-table tbody tr.folder-row', pager: '#folder-pager', perPage: 10 });
    });
</script>
<script src="{{ URL::asset('proofing-assets/js/proofing/checkbox_proofing_status.js') }}"></script>
@stop
