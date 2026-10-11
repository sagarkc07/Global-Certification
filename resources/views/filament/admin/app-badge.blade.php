{{-- Read by resources/js/admin-app.js to show the number of new requests on the app icon. --}}
<div hidden data-admin-new-requests="{{ \App\Support\AdminPush::newRequestCount() }}"></div>
