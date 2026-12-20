// jQuery dipasang di window lebih dulu, karena script tema dan script di
// halaman (DataTables, select2, $(document).on(...)) memakai $ global.
import $ from 'jquery';

window.$ = window.jQuery = $;

export default $;
