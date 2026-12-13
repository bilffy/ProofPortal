@extends('proofing.layouts.master')
@section('title', 'MyReports')

@section('content')

    @php
        $currentReportParam = $reportParams[$passedParamCount];
        $choiceFilerValue = '';
        // // Reverse routing logic for links
        $urlArray = request()->route()->parameters();
    @endphp

    <div class="row">
        <div class="col-md-12 col-xl-8 m-xl-auto">
            <div class="reports">
                <div class="card proofing-box">
                    <div class="card-header proofing-table-header">
                        <div>
                            <legend>{{ $reportName }}</legend>
                            <p class="mb-0">{{ $reportDescription }}</p>
                        </div>
                        @if (empty($emptyMessage))
                            <div>
                                <x-proofing.table-search id="choice-name-filter" placeholder="{{ __('Start typing a :name name to filter by...', ['name' => $currentReportParam['name']]) }}" />
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        @if (!empty($emptyMessage))
                                {{ $emptyMessage }}
                        @else
                        
                        @php
                            $query = $currentReportParam['query'];
                            $k = last(explode('.', $currentReportParam['keyField']));
                            $v = last(explode('.', $currentReportParam['valueField']));
                        @endphp

                        <table class="proofing-table">
                            <thead>
                                <tr>
                                    <th scope="col">
                                        {{ $currentReportParam['name'] }}
                                    </th>
                                    <th scope="col" class="text-center">Select</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($query as $record)
                                    @php
                                        $title = isset($record->ts_season_id)
                                            ? __(':name (:season)', ['name' => $record->$v, 'season' => $seasonList[$record->ts_season_id] ?? ''])
                                            : __(':name', ['name' => $record->$v]);

                                        // Encrypt the parameter value for security
                                        $encryptedParamValue = Crypt::encryptString($record->$k);
                                        
                                        $url = array_merge($urlArray, [$encryptedParamValue]);
                                        $url = url('reports/'.implode('/', $urlArray));
                                    @endphp
                                    <tr class="choice" data-choice-name="{{ strtolower($title) }}">
                                        <td class="align-middle">
                                            {{ $title }}
                                        </td>
                                        <td class="align-middle text-center">
                                            <a href="{{$url}}/{{$encryptedParamValue}}" class="btn btn-link">Select</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="proofing-pager" id="choice-pager"></div>
                        @endif
                    </div>

                    <div class="card-footer proofing-card-footer">
                        <a href="{{ url()->previous() }}" class="btn-cancel-outline">{{ __('Cancel') }}</a>
                        <a href="{{ route('reports') }}" class="btn btn-primary btn-rounded">{{ __('All Reports') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <script src="{{ URL::asset('proofing-assets/js/proofing/proofing-pager.js') }}"></script>
    <script>
        $(document).ready(function () {
            var pager = $('#choice-pager').length
                ? proofingPaginate({ rows: '.choice:not(.filtered-out)', pager: '#choice-pager', perPage: 10 })
                : null;
            filterChoicesTable();

            $('#choice-name-filter').keyup(filterChoicesTable);
            $('.proofing-search-clear').on('click', function () {
                $('#choice-name-filter').val('').trigger('keyup').trigger('focus');
            });

            function filterChoicesTable() {
                let filterByTextOriginal = $('#choice-name-filter').val();
                let filterByText = filterByTextOriginal.toLowerCase().replace("'", "\\'");

                if (filterByText.length >= 1) {
                    // Hide all choices first
                    $(".choice").addClass("filtered-out").removeClass("exact-match");
                    
                    // Find all matching choices
                    let allMatches = $("[data-choice-name*='" + filterByText + "']");
                    
                    // Separate exact matches from partial matches
                    let exactMatches = [];
                    let partialMatches = [];
                    
                    allMatches.each(function() {
                        let choiceName = $(this).data('choice-name');
                        if (choiceName === filterByText) {
                            exactMatches.push(this);
                            $(this).addClass("exact-match");
                        } else {
                            partialMatches.push(this);
                        }
                    });
                    
                    // Show exact matches first, then partial matches
                    $(exactMatches).removeClass("filtered-out");
                    $(partialMatches).removeClass("filtered-out");
                    
                    let foundCount = allMatches.length;
                    let exactCount = exactMatches.length;
                    
                    if (exactCount > 0) {
                        $("#choice-name-filter-feedback").html(
                            "Found " + foundCount + " records containing '" + filterByTextOriginal + "'. " +
                            "<strong>" + exactCount + " exact match(es)</strong> shown first."
                        );
                    } else {
                        $("#choice-name-filter-feedback").text(
                            "Found " + foundCount + " records containing '" + filterByTextOriginal + "'."
                        );
                    }
                } else {
                    $(".choice").removeClass("filtered-out").removeClass("exact-match");
                    $("#choice-name-filter-feedback").text("");
                }
                if (pager) pager.refresh();
            }
        });
    </script>
    
    <style>
        .proofing-table .btn-link { padding: 0; }
        .choice.filtered-out { display: none; }
        body .card.proofing-box .card-header.proofing-table-header { border-bottom: 0; }
        /* Highlight exact matches */
        tr.exact-match {
            background-color: #e8f4f8 !important;
            border-left: 4px solid #0066cc;
        }
        tr.exact-match td {
            font-weight: 600;
        }
    </style>
@stop

