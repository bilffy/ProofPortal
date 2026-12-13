@props(['id', 'placeholder' => 'Search...'])

{{-- Search box matching livewire/school-list.blade.php. Styled in proofing-table.css; wired to DataTables via ajaxcontrol.js (#{id} keyup). --}}
<div class="proofing-search">
    <span class="proofing-search-icon"><x-icon icon="search"/></span>
    <input type="text" id="{{ $id }}" placeholder="{{ $placeholder }}" autocomplete="off" class="proofing-search-input" />
    <button type="button" class="proofing-search-clear" aria-label="Clear search">
        <svg width="16" height="16" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</div>
