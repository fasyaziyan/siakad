// Halaman login. Dulu memakai jQuery, Bootstrap dan SweetAlert2 dari
// public/login/js dan CDN.
import $ from './jquery-global';
import 'bootstrap';
import Swal from 'sweetalert2';

import { pasangFlash } from './siakad';

window.Swal = Swal;

// Tombol mata untuk melihat password.
$('.toggle-password').on('click', function () {
    $(this).toggleClass('fa-eye fa-eye-slash');
    const input = $($(this).attr('toggle'));
    input.attr('type', input.attr('type') === 'password' ? 'text' : 'password');
});

pasangFlash();
