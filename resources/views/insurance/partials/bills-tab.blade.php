{{--
  Layout-free bills/review content for the billing screen.

  Loaded over AJAX for the "Insurance Bills" (mode=insurance) and "Bills
  Awaiting Review" (mode=review) tabs. The summary figures and the filter bar
  live in the same fragment so the filter bar can swap only the #bills-results
  region and refresh the [data-bills-summary] figures without a full reload.
--}}
@include('insurance.partials.summary')

@include('insurance.partials.filter-bar')
@include('insurance.partials.bills-body')

@stack('scripts')
